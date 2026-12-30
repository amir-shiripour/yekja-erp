<?php

namespace Modules\Clients\Entities;

use App\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ClientSetting extends Model
{
    protected $table = 'client_settings';
    protected $fillable = ['tenant_id', 'key', 'value'];

    protected static function getBulkCacheKey(): string
    {
        $tenantId = app(TenantManager::class)->getTenantId() ?? 'direct';

        return "clients.settings.{$tenantId}.all";
    }

    /**
     * Query settings belonging to the current tenant scope only (central rows when no tenant is active).
     */
    protected static function forCurrentTenant(): \Illuminate\Database\Eloquent\Builder
    {
        $tenantId = app(TenantManager::class)->getTenantId();
        $query = static::query();

        return $tenantId === null
            ? $query->whereNull('tenant_id')
            : $query->where('tenant_id', $tenantId);
    }

    protected static function getCacheKey(string $key): string
    {
        $tenantId = app(TenantManager::class)->getTenantId() ?? 'direct';

        return "clients.settings.{$tenantId}.{$key}";
    }

    /**
     * Load all settings for the current tenant scope in a single cached query.
     *
     * @return array<string, mixed>
     */
    public static function getAllCached(): array
    {
        $bulkKey = static::getBulkCacheKey();

        try {
            $cached = cache()->remember($bulkKey, 3600, function (): array {
                return static::forCurrentTenant()->pluck('value', 'key')->all();
            });

            return is_array($cached) ? $cached : [];
        } catch (\Throwable) {
            try {
                return static::forCurrentTenant()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                return [];
            }
        }
    }

    /**
     * Resolve multiple keys with defaults in O(1) from the bulk cache.
     *
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public static function getMany(array $defaults): array
    {
        $all = static::getAllCached();
        $result = [];

        foreach ($defaults as $key => $default) {
            if (array_key_exists($key, $all) && $all[$key] !== null) {
                $result[$key] = $all[$key];
            } else {
                $result[$key] = $default;
            }
        }

        return $result;
    }

    public static function getValue(string $key, $default = null)
    {
        $all = static::getAllCached();

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $default;
    }

    public static function setValue(string $key, $value): void
    {
        static::updateOrCreate(
            ['tenant_id' => app(TenantManager::class)->getTenantId(), 'key' => $key],
            ['value' => $value]
        );
        static::forgetKeys([$key]);
    }

    /**
     * Atomically persist multiple setting keys inside a DB transaction and invalidate caches.
     *
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        if (empty($values)) {
            return;
        }

        DB::transaction(function () use ($values): void {
            $tenantId = app(TenantManager::class)->getTenantId();

            foreach ($values as $key => $value) {
                static::updateOrCreate(
                    ['tenant_id' => $tenantId, 'key' => (string) $key],
                    ['value' => $value]
                );
            }
        });

        static::forgetKeys(array_keys($values));
    }

    /**
     * Forget the bulk cache key plus any legacy per-key entries.
     *
     * @param  array<int, string>  $keys
     */
    public static function forgetKeys(array $keys = []): void
    {
        try {
            cache()->forget(static::getBulkCacheKey());
            foreach ($keys as $key) {
                cache()->forget(static::getCacheKey((string) $key));
            }
        } catch (\Throwable) {
        }
    }
}
