<?php

namespace Modules\Booking\Entities;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class BookingSlotHold extends Model
{
    protected $table = 'booking_slot_holds';

    public $timestamps = false;

    protected $fillable = [
        
        'tenant_id','service_id',
        'provider_user_id',
        'client_temp_key',
        'start_at_utc',
        'end_at_utc',
        'expires_at_utc',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * The *_at_utc columns are stored as raw UTC. Eloquent's default datetime
     * cast re-interprets the raw value in the application timezone
     * (Asia/Tehran), which shifted every timestamp by +3:30 and made holds
     * overlap the wrong slots. Parse/serialize them as UTC instead.
     */
    protected function startAtUtc(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->asUtcCarbon($value),
            set: fn ($value) => $this->asUtcCarbon($value),
        );
    }

    protected function endAtUtc(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->asUtcCarbon($value),
            set: fn ($value) => $this->asUtcCarbon($value),
        );
    }

    protected function expiresAtUtc(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->asUtcCarbon($value),
            set: fn ($value) => $this->asUtcCarbon($value),
        );
    }

    protected function asUtcCarbon(mixed $value): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        $dt = $value instanceof Carbon
            ? $value
            : Carbon::parse($value, 'UTC');

        return $dt->copy()->setTimezone('UTC');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_user_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(BookingService::class, 'service_id');
    }

    public function isExpired(): bool
    {
        $expiresAt = $this->expires_at_utc;

        if (!$expiresAt) {
            return true;
        }

        return $expiresAt->lessThanOrEqualTo(now('UTC'));
    }
}
