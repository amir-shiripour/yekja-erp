<?php

namespace Modules\Booking\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class BookingService extends Model
{
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_INACTIVE = 'INACTIVE';

    public const ONLINE_MODE_INHERIT = 'INHERIT';
    public const ONLINE_MODE_FORCE_ON = 'FORCE_ON';
    public const ONLINE_MODE_FORCE_OFF = 'FORCE_OFF';

    public const PAYMENT_MODE_NONE = 'NONE';
    public const PAYMENT_MODE_OPTIONAL = 'OPTIONAL';
    public const PAYMENT_MODE_REQUIRED = 'REQUIRED';

    public const PAYMENT_AMOUNT_FULL = 'FULL';
    public const PAYMENT_AMOUNT_DEPOSIT = 'DEPOSIT';
    public const PAYMENT_AMOUNT_FIXED = 'FIXED_AMOUNT';

    protected $table = 'booking_services';

    protected $fillable = [
        'tenant_id',
        'owner_user_id',
        'name',
        'description',
        'slug',
        'status',
        'color',
        'sort_order',
        'base_price',
        'base_price_mode',
        'discount_price',
        'discount_from',
        'discount_to',
        'category_id',
        'online_booking_mode',
        'auto_confirm_online_booking',
        'credit_client_wallet',
        'payment_mode',
        'payment_amount_type',
        'payment_amount_value',
        'appointment_form_id',
        'client_profile_required_fields',
        'provider_can_customize',
        'custom_schedule_enabled',
        'requires_tooth_selection',
        'buffer_before_minutes',
        'buffer_after_minutes',
        'custom_prices',
        'installments',
        'installment_settings',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'base_price' => 'decimal:0',
        'discount_price' => 'decimal:0',
        'payment_amount_value' => 'decimal:0',
        'discount_from' => 'datetime',
        'discount_to' => 'datetime',
        'client_profile_required_fields' => 'array',
        'provider_can_customize' => 'boolean',
        'custom_schedule_enabled' => 'boolean',
        'requires_tooth_selection' => 'boolean',
        'auto_confirm_online_booking' => 'boolean',
        'credit_client_wallet' => 'boolean',
        'custom_prices' => 'array',
        'installments' => 'array',
        'installment_settings' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            if (!$m->slug) {
                $m->slug = static::makeUniqueSlug($m->name);
            }
        });
    }

    protected static function makeUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if (!$base) {
            $base = 'srv-' . Str::lower(Str::random(6));
        }

        $slug = $base;
        $i = 1;
        while (static::slugExistsForCurrentTenant($slug)) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    /**
     * Slugs are unique per tenant (including the central/direct tenant_id NULL scope),
     * matching the composite unique index (tenant_id, slug).
     */
    protected static function slugExistsForCurrentTenant(string $slug): bool
    {
        $tenantId = app(\App\Tenancy\TenantManager::class)->getTenantId();

        $query = static::withoutGlobalScope(\App\Tenancy\Scopes\TenantScope::class)
            ->where('slug', $slug);

        return $tenantId === null
            ? $query->whereNull('tenant_id')->exists()
            : $query->where('tenant_id', $tenantId)->exists();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookingCategory::class, 'category_id');
    }

    public function appointmentForm(): BelongsTo
    {
        return $this->belongsTo(BookingForm::class, 'appointment_form_id');
    }

    public function serviceProviders(): HasMany
    {
        return $this->hasMany(BookingServiceProvider::class, 'service_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'service_id');
    }

    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\User::class, 'booking_service_providers', 'service_id', 'provider_user_id')
            ->withPivot(['id', 'is_active', 'customization_enabled'])
            ->withTimestamps();
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(BookingCategory::class, 'booking_category_service', 'service_id', 'category_id')
            ->orderBy('booking_categories.sort_order', 'asc')
            ->orderBy('booking_categories.name', 'asc')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Ensures that this service has at least one active provider.
     * In solo mode or when no specialist is assigned, automatically binds
     * the tenant manager/admin or service owner as the default provider.
     */
    public function ensureDefaultProvider(): ?BookingServiceProvider
    {
        $activeProvider = $this->serviceProviders()->where('is_active', true)->first();
        if ($activeProvider) {
            return $activeProvider;
        }

        $providerUser = null;
        if ($this->owner_user_id) {
            $providerUser = \App\Models\User::find($this->owner_user_id);
        }

        if (! $providerUser && $this->tenant_id) {
            $providerUser = \App\Models\User::query()
                ->where('tenant_id', $this->tenant_id)
                ->whereHas('roles', fn ($r) => $r->where('name', 'admin'))
                ->first()
                ?? \App\Models\User::query()
                    ->where('tenant_id', $this->tenant_id)
                    ->orderBy('id', 'asc')
                    ->first();
        }

        if (! $providerUser && auth()->check()) {
            $providerUser = auth()->user();
        }

        if ($providerUser) {
            return BookingServiceProvider::updateOrCreate(
                [
                    'service_id' => $this->id,
                    'provider_user_id' => $providerUser->id,
                ],
                [
                    'tenant_id' => $this->tenant_id ?? $providerUser->tenant_id,
                    'is_active' => true,
                    'customization_enabled' => true,
                    'override_status_mode' => BookingServiceProvider::OVERRIDE_MODE_INHERIT,
                ]
            );
        }

        return null;
    }
}
