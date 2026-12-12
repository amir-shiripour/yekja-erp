<?php

namespace Modules\ContractForge\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class ContractSignatureOtp extends Model
{
    protected $table = 'contract_signature_otps';

    protected $fillable = [
        'tenant_id',
        'contract_id',
        'user_id',
        'phone',
        'code_hash',
        'document_hash',
        'attempts',
        'max_attempts',
        'sms_message_id',
        'expires_at',
        'verified_at',
        'invalidated_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'invalidated_at' => 'datetime',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isInvalidated(): bool
    {
        return $this->invalidated_at !== null;
    }

    public function isUsable(): bool
    {
        return ! $this->isExpired()
            && ! $this->isVerified()
            && ! $this->isInvalidated()
            && $this->attempts < $this->max_attempts;
    }
}
