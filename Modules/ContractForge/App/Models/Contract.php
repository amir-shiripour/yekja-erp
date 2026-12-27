<?php

namespace Modules\ContractForge\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\User;
use Modules\Clients\Entities\Client;

class Contract extends Model
{
    /**
     * Route binding must not rely on the tenant global scope: a reseller has no
     * tenant context but may legitimately manage its sub-tenants' contracts.
     * Every controller action calls authorizeContractRead() afterwards.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        return static::withoutGlobalScopes()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->first();
    }

    protected $table = 'contracts';

    protected static function booted(): void
    {
        // Contracts contain personal data, so every query must stay inside the
        // current tenant. Legacy/system rows keep tenant_id = null and are only
        // visible in a central (no tenant) context.
        static::addGlobalScope(new \App\Tenancy\Scopes\TenantScope());
    }

    protected $fillable = [
        'contract_number',
        'template_id',
        'rule_id',
        'contractable_type',
        'contractable_id',
        'client_id',
        'user_id',
        'tenant_id',
        'title',
        'blocks_data',
        'rendered_body',
        'status',
        'signed_at',
        'meta',
        'notes',
    ];

    protected $casts = [
        'blocks_data' => 'array',
        'meta' => 'array',
        'signed_at' => 'datetime',
    ];

    public function template(): BelongsTo
    {
        // Global (platform) and reseller templates intentionally keep
        // tenant_id = null, so TenantScope would hide them from a tenant
        // context even though the contract itself already passed the tenant
        // boundary and template-access checks at issuance time.
        return $this->belongsTo(ContractTemplate::class, 'template_id')
            ->withoutGlobalScope(\App\Tenancy\Scopes\TenantScope::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(ContractRule::class, 'rule_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function contractable(): MorphTo
    {
        return $this->morphTo();
    }

    public function signatureLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContractSignatureLog::class, 'contract_id')->latest('id');
    }

    /**
     * Safely resolve the contract party display name across supported modules.
     */
    public function getPartyNameAttribute(): string
    {
        if ($this->relationLoaded('client') && $this->client) {
            return $this->client->full_name ?: 'بدون نام';
        }

        if ($this->client_id && $this->client) {
            return $this->client->full_name ?: 'بدون نام';
        }

        try {
            $entity = \Modules\ContractForge\Services\ContractSubjectResolver::forContractSafe($this);
            if ($entity) {
                return $entity->full_name
                    ?? $entity->patient_name
                    ?? $entity->name
                    ?? (method_exists($entity, 'getContractTitle') ? $entity->getContractTitle() : 'بدون نام');
            }
        } catch (\Throwable $e) {
            // Module for contractable entity may be disabled/removed
        }

        return 'بدون نام';
    }

    /**
     * Get a user-friendly status badge markup or class.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'پیش‌نویس',
            'active' => 'فعال / در انتظار امضا',
            'signed' => 'امضا شده',
            'cancelled' => 'لغو شده',
            default => $this->status,
        };
    }
}
