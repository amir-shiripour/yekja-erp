<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Models;

use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\ContractForge\App\Models\Contract;
use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
use Modules\ResellerHub\App\Enums\KycTier;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int|null $reseller_id
 * @property int $user_id
 * @property int $tier
 * @property string $status
 * @property array|null $payload
 * @property array|null $documents
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $rejection_reason
 * @property Carbon|null $expires_at
 * @property-read Tenant $tenant
 * @property-read Reseller|null $reseller
 * @property-read User $user
 * @property-read User|null $reviewer
 */
class ResellerKycSubmission extends Model
{
    protected $table = 'reseller_kyc_submissions';

    protected $fillable = [
        'tenant_id',
        'reseller_id',
        'user_id',
        'tier',
        'contract_id',
        'status',
        'payload',
        'documents',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'expires_at',
    ];

    protected $casts = [
        'tier' => 'integer',
        'contract_id' => 'integer',
        'payload' => 'array',
        'documents' => 'array',
        'reviewed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function tierEnum(): KycTier
    {
        return KycTier::fromInt((int) $this->tier);
    }

    public function statusEnum(): KycSubmissionStatus
    {
        return KycSubmissionStatus::tryFrom((string) $this->status) ?? KycSubmissionStatus::Pending;
    }

    public function isPending(): bool
    {
        return $this->status === KycSubmissionStatus::Pending->value;
    }

    public function isApproved(): bool
    {
        return $this->status === KycSubmissionStatus::Approved->value
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeForReseller(Builder $query, int $resellerId): Builder
    {
        return $query->where('reseller_id', $resellerId);
    }
}
