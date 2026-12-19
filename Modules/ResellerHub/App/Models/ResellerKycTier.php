<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Enums\KycCapability;

/**
 * @property int $id
 * @property int|null $reseller_id
 * @property int $level
 * @property string $name
 * @property string|null $description
 * @property string $color
 * @property bool $requires_manual_review
 * @property array<int, string>|null $unlocked_capabilities
 * @property bool $is_active
 */
class ResellerKycTier extends Model
{
    protected $table = 'reseller_kyc_tiers';

    protected $fillable = [
        'reseller_id',
        'level',
        'name',
        'description',
        'color',
        'requires_manual_review',
        'required_contract_template_id',
        'unlocked_capabilities',
        'is_active',
    ];

    protected $casts = [
        'level' => 'integer',
        'requires_manual_review' => 'boolean',
        'required_contract_template_id' => 'integer',
        'unlocked_capabilities' => 'array',
        'is_active' => 'boolean',
    ];

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function scopeForReseller(Builder $query, ?int $resellerId): Builder
    {
        return $resellerId !== null
            ? $query->where('reseller_id', $resellerId)
            : $query->whereNull('reseller_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function unlocks(string $capability): bool
    {
        return in_array($capability, (array) ($this->unlocked_capabilities ?? []), true);
    }

    /**
     * The next available stage level for a reseller.
     *
     * Stage 1 is always mandatory, so a new stage starts at 2. Subsequent
     * stages always take max(level) + 1 (e.g. existing stage 2 => new stage 3).
     * Pass $lockForUpdate inside a write transaction to serialise concurrent
     * inserts; the unique (reseller_id, level) index remains the final guard.
     */
    public static function nextLevelForReseller(?int $resellerId, bool $lockForUpdate = false): int
    {
        if (!Schema::hasTable('reseller_kyc_tiers')) {
            return 2;
        }

        $query = static::query()->forReseller($resellerId);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $maxLevel = (int) ($query->pluck('level')->max() ?? 1);

        return max(2, $maxLevel + 1);
    }

    /**
     * Load all tiers for a reseller, auto-seeding clean editable defaults if none exist yet.
     *
     * @return Collection<int, self>
     */
    public static function forResellerOrSeed(?int $resellerId, bool $onlyActive = false): Collection
    {
        if (!Schema::hasTable('reseller_kyc_tiers')) {
            return new Collection();
        }

        $query = static::query()->forReseller($resellerId)->orderBy('level');
        $existing = $query->get();

        if ($existing->isEmpty()) {
            $defaults = [
                [
                    'reseller_id' => $resellerId,
                    'level' => 1,
                    'name' => 'سطح ۱ — احراز هویت پایه',
                    'description' => 'تکمیل اطلاعات هویتی اولیه جهت شروع فعالیت مالی.',
                    'color' => 'sky',
                    'requires_manual_review' => true,
                    'unlocked_capabilities' => [KycCapability::PaymentCardToCard->value],
                    'is_active' => true,
                ],
                [
                    'reseller_id' => $resellerId,
                    'level' => 2,
                    'name' => 'سطح ۲ — احراز هویت کسب‌وکار',
                    'description' => 'بارگذاری مدارک هویتی و بانکی جهت فعال‌سازی درگاه پرداخت آنلاین.',
                    'color' => 'emerald',
                    'requires_manual_review' => true,
                    'unlocked_capabilities' => [
                        KycCapability::PaymentOnlineGateway->value,
                        KycCapability::PaymentInstallment->value,
                    ],
                    'is_active' => true,
                ],
            ];

            foreach ($defaults as $row) {
                static::firstOrCreate(
                    ['reseller_id' => $row['reseller_id'], 'level' => $row['level']],
                    $row
                );
            }

            $existing = static::query()->forReseller($resellerId)->orderBy('level')->get();
        }

        return $onlyActive ? $existing->where('is_active', true)->values() : $existing;
    }

    /**
     * Fallback lookup for global/first-available tiers (useful in admin custom-field forms).
     *
     * @return Collection<int, self>
     */
    public static function allAvailableForAdmin(?int $resellerId = null): Collection
    {
        if (!Schema::hasTable('reseller_kyc_tiers')) {
            return new Collection();
        }

        if ($resellerId !== null) {
            return static::forResellerOrSeed($resellerId);
        }

        $any = static::query()->orderBy('level')->get()->unique('level')->values();
        if ($any->isNotEmpty()) {
            return $any;
        }

        return static::forResellerOrSeed(null);
    }

    public function badgeClasses(): string
    {
        return match ($this->color) {
            'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/50',
            'sky' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/50',
            'amber' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/50',
            'purple' => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/50',
            'rose' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/50',
            default => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/50',
        };
    }
}
