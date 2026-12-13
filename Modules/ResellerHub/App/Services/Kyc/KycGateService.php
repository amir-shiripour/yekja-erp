<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Services\Kyc;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Enums\KycCapability;
use Modules\ResellerHub\App\Enums\KycTier;
use Modules\ResellerHub\App\Exceptions\KycRequiredException;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Models\ResellerSetting;

class KycGateService
{
    /** @var array<string, bool> Request-level schema memoization to avoid repeated information_schema queries */
    private static array $schemaMemo = [];

    /** @var array<int, array<string, int>> Cached reseller capability matrices */
    private static array $matrixMemo = [];

    /** Useful for long-running workers and tests that swap databases. */
    public static function flushCache(): void
    {
        self::$schemaMemo = [];
        self::$matrixMemo = [];
    }

    private static function hasTableCached(string $table): bool
    {
        $k = "tbl:{$table}";
        return self::$schemaMemo[$k] ??= Schema::hasTable($table);
    }

    private static function hasColumnCached(string $table, string $column): bool
    {
        $k = "col:{$table}.{$column}";
        return self::$schemaMemo[$k] ??= (self::hasTableCached($table) && Schema::hasColumn($table, $column));
    }

    public function isEnforcementEnabled(?int $resellerId): bool
    {
        if (!$resellerId || !self::hasColumnCached('reseller_settings', 'kyc_enforcement_enabled')) {
            return true;
        }

        $setting = ResellerSetting::find($resellerId);
        if (!$setting) {
            return true;
        }

        return (bool)($setting->kyc_enforcement_enabled ?? true);
    }

    /**
     * Maximum submission attempts allowed per KYC tier (null = unlimited).
     */
    public function maxAttemptsPerTier(?int $resellerId): ?int
    {
        if (!$resellerId || !self::hasColumnCached('reseller_settings', 'kyc_max_attempts_per_tier')) {
            return null;
        }

        $val = ResellerSetting::find($resellerId)?->kyc_max_attempts_per_tier;
        return ($val !== null && (int)$val > 0) ? (int)$val : null;
    }

    /**
     * Remaining submission attempts for a tenant on a specific tier (null = unlimited).
     */
    public function remainingAttempts(Tenant $tenant, int $tierLevel): ?int
    {
        $max = $this->maxAttemptsPerTier($tenant->reseller_id);
        if ($max === null) {
            return null;
        }

        if (!self::hasTableCached('reseller_kyc_submissions')) {
            return $max;
        }

        $used = ResellerKycSubmission::query()
            ->forTenant($tenant->id)
            ->where('tier', $tierLevel)
            ->count();

        return max(0, $max - $used);
    }

    /**
     * @return Collection<int, ResellerKycTier>
     */
    public function getActiveTiers(?int $resellerId): Collection
    {
        if (!self::hasTableCached('reseller_kyc_tiers')) {
            return new Collection();
        }

        return ResellerKycTier::forResellerOrSeed($resellerId, true);
    }

    public function effectiveLevel(?Tenant $tenant): int
    {
        if (!$tenant) {
            return 255;
        }

        if (!$this->isEnforcementEnabled($tenant->reseller_id)) {
            return 255;
        }

        return (int)($tenant->kyc_level ?? 0);
    }

    public function effectiveTier(?Tenant $tenant): KycTier
    {
        $level = $this->effectiveLevel($tenant);
        if ($level >= 3) {
            return KycTier::Enterprise;
        }

        return KycTier::fromInt($level);
    }

    public function currentTierModel(?Tenant $tenant): ?ResellerKycTier
    {
        if (!$tenant || (int)($tenant->kyc_level ?? 0) <= 0) {
            return null;
        }

        return $this->getActiveTiers($tenant->reseller_id)
            ->firstWhere('level', (int)$tenant->kyc_level);
    }

    public function currentTierLabel(?Tenant $tenant): string
    {
        if (!$tenant) {
            return 'سیستم مرکزی';
        }

        $level = (int)($tenant->kyc_level ?? 0);
        if ($level <= 0) {
            return 'احراز نشده (سطح ۰)';
        }

        $model = $this->currentTierModel($tenant);
        return $model ? $model->name : "سطح {$level}";
    }

    /**
     * Level configured in the reseller's financial policy screen (settings matrix).
     * Kept separate from stage definitions: the stricter source always wins.
     */
    private function policyMatrixLevel(string $capKey, ?int $resellerId): int
    {
        if (!$resellerId || !self::hasColumnCached('reseller_settings', 'kyc_capability_matrix')) {
            return 0;
        }

        if (!array_key_exists($resellerId, self::$matrixMemo)) {
            $matrix = ResellerSetting::find($resellerId)?->kyc_capability_matrix;
            self::$matrixMemo[$resellerId] = is_array($matrix) ? $matrix : [];
        }

        $matrix = self::$matrixMemo[$resellerId];

        // No matrix at all -> let tier definitions / enum defaults decide.
        if ($matrix === []) {
            return 0;
        }

        // A configured matrix that predates a newly added capability must not
        // silently leave it unrestricted: fall back to its default tier.
        if (! array_key_exists($capKey, $matrix)) {
            return max(0, (int) (KycCapability::tryFrom($capKey)?->defaultTier()->value ?? 0));
        }

        return max(0, (int) $matrix[$capKey]);
    }

    public function requiredLevel(KycCapability|string $capability, ?int $resellerId = null): int
    {
        $capKey = $capability instanceof KycCapability ? $capability->value : $capability;
        $policyLevel = $this->policyMatrixLevel($capKey, $resellerId);

        // 1. Dynamic DB tiers (stage definitions) -> stricter of tier and policy.
        if ($resellerId !== null && self::hasTableCached('reseller_kyc_tiers')) {
            $tiers = $this->getActiveTiers($resellerId);
            if ($tiers->isNotEmpty()) {
                $tierLevel = 0;
                foreach ($tiers as $tier) {
                    if ($tier->unlocks($capKey)) {
                        $tierLevel = (int) $tier->level;
                        break;
                    }
                }

                return max($policyLevel, $tierLevel);
            }
        }

        // 2. Fallback to enum default (no reseller context / DB-less unit tests).
        $capEnum = $capability instanceof KycCapability ? $capability : KycCapability::tryFrom($capKey);
        $fallback = $capEnum ? $capEnum->defaultTier()->value : 0;

        return max($policyLevel, $fallback);
    }

    public function requiredTier(KycCapability|string $capability, ?int $resellerId = null): KycTier
    {
        $lvl = $this->requiredLevel($capability, $resellerId);
        return $lvl >= 3 ? KycTier::Enterprise : KycTier::fromInt($lvl);
    }

    public function requiredTierLabel(KycCapability|string $capability, ?int $resellerId = null): string
    {
        $level = $this->requiredLevel($capability, $resellerId);
        if ($level <= 0) {
            return 'بدون نیاز به احراز';
        }

        $model = $this->getActiveTiers($resellerId)->firstWhere('level', $level);
        return $model ? $model->name : "سطح {$level}";
    }

    public function can(?Tenant $tenant, KycCapability|string $capability): bool
    {
        $effective = $this->effectiveLevel($tenant);
        $required = $this->requiredLevel($capability, $tenant?->reseller_id);

        return $effective >= $required;
    }

    public function assertCan(?Tenant $tenant, KycCapability|string $capability): void
    {
        $cap = $capability instanceof KycCapability ? $capability : KycCapability::from($capability);
        $effective = $this->effectiveLevel($tenant);
        $required = $this->requiredLevel($cap, $tenant?->reseller_id);

        if ($effective < $required) {
            $reqLabel = $this->requiredTierLabel($cap, $tenant?->reseller_id);
            $curLabel = $this->currentTierLabel($tenant);

            throw new KycRequiredException(
                $cap,
                $this->effectiveTier($tenant),
                $this->requiredTier($cap, $tenant?->reseller_id),
                "برای استفاده از قابلیت «{$cap->label()}» تکمیل «{$reqLabel}» الزامی است (وضعیت فعلی شما: {$curLabel})."
            );
        }
    }

    /**
     * Single Source of Truth payment-settings KYC guard (used by both UserPaymentSettingsController & SettingsController).
     */
    public function assertPaymentSettingsAllowed(?Tenant $tenant, array $data): void
    {
        if (!$tenant) {
            return;
        }

        $methods = is_array($data['active_payment_methods'] ?? null) ? $data['active_payment_methods'] : [];
        $bankAccounts = is_array($data['bank_transfer_accounts'] ?? null) ? array_filter($data['bank_transfer_accounts']) : [];
        $hasActiveGateway = in_array('online', $methods, true)
            || ($data['zarinpal_status'] ?? null) === 'active'
            || ($data['zibal_status'] ?? null) === 'active'
            || ($data['behpardakht_status'] ?? null) === 'active'
            || ($data['sep_status'] ?? null) === 'active';

        if (in_array('transfer', $methods, true) || !empty($bankAccounts)) {
            $this->assertCan($tenant, KycCapability::PaymentCardToCard);
        }
        if ($hasActiveGateway) {
            $this->assertCan($tenant, KycCapability::PaymentOnlineGateway);
        }
        if (in_array('installment', $methods, true)) {
            $this->assertCan($tenant, KycCapability::PaymentInstallment);
        }
        if (in_array('pos', $methods, true)) {
            $this->assertCan($tenant, KycCapability::PaymentPos);
        }
        if (in_array('cod', $methods, true)) {
            $this->assertCan($tenant, KycCapability::PaymentCashOnDelivery);
        }
    }

    /**
     * @return array<string, array{capability: string, label: string, required_tier: int, required_tier_label: string, allowed: bool}>
     */
    public function summaryForTenant(?Tenant $tenant): array
    {
        $out = [];
        foreach (KycCapability::cases() as $cap) {
            $required = $this->requiredLevel($cap, $tenant?->reseller_id);
            $out[$cap->value] = [
                'capability' => $cap->value,
                'label' => $cap->label(),
                'required_tier' => $required,
                'required_tier_label' => $this->requiredTierLabel($cap, $tenant?->reseller_id),
                'allowed' => $this->can($tenant, $cap),
            ];
        }

        return $out;
    }
}
