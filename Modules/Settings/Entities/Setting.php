<?php

namespace Modules\Settings\Entities;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['tenant_id', 'key', 'value'];

    protected $casts = [
        'tenant_id' => 'integer',
    ];

    protected static function booted(): void
    {
        $flush = static function (): void {
            try {
                app(\Modules\Settings\Services\TenantSettingsService::class)->flush();
            } catch (\Throwable) {
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }

    public function scopeGlobalOnly($query)
    {
        return $query->whereNull('tenant_id');
    }

    public function scopeForTenant($query, ?int $tenantId)
    {
        return $tenantId === null
            ? $query->whereNull('tenant_id')
            : $query->where('tenant_id', $tenantId);
    }
}
