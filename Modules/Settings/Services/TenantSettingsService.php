<?php

declare(strict_types=1);

namespace Modules\Settings\Services;

use App\Tenancy\Scopes\TenantScope;
use App\Tenancy\TenantManager;
use Modules\Settings\Entities\Setting;

/**
 * Single source of truth for reading/writing platform settings with tenant overrides.
 *
 * Resolution order (best practice for multi-tenant SaaS):
 *   1. tenant-specific row (tenant_id = current tenant)
 *   2. platform default row (tenant_id = NULL)
 *
 * Writes from a tenant context always create/update a tenant-scoped override and
 * never touch the global platform row. Writes from the central context (no tenant)
 * update the global row.
 */
class TenantSettingsService
{
    /** @var array<string, array<string, mixed>> */
    protected array $memo = [];

    public function currentTenantId(): ?int
    {
        $manager = app(TenantManager::class);

        return $manager->hasTenant() ? (int) $manager->getTenantId() : null;
    }

    /**
     * All settings visible in the current context (global defaults overlaid by tenant overrides).
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->allForTenant($this->currentTenantId());
    }

    /**
     * All settings visible to an explicit tenant (null = global platform settings only).
     *
     * @return array<string, mixed>
     */
    public function allForTenant(?int $tenantId): array
    {
        $cacheKey = $tenantId === null ? 'global' : 'tenant:' . $tenantId;
        if (array_key_exists($cacheKey, $this->memo)) {
            return $this->memo[$cacheKey];
        }

        $query = Setting::query()->withoutGlobalScope(TenantScope::class);

        if ($tenantId === null) {
            $query->whereNull('tenant_id');
        } else {
            $query->where(function ($q) use ($tenantId) {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
            });
        }

        // Global rows first, tenant rows last so tenant values win when keys collide.
        $rows = $query
            ->orderByRaw('CASE WHEN tenant_id IS NULL THEN 0 ELSE 1 END')
            ->get(['key', 'value', 'tenant_id']);

        $result = [];
        foreach ($rows as $row) {
            $key = (string) $row->key;
            if ($key === '') {
                continue;
            }
            $result[$key] = $row->value;
        }

        return $this->memo[$cacheKey] = $result;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function getForTenant(?int $tenantId, string $key, mixed $default = null): mixed
    {
        $all = $this->allForTenant($tenantId);

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Persist a setting in the current context: tenant override inside a tenant
     * request, global value in the central context.
     */
    public function set(string $key, mixed $value): Setting
    {
        return $this->setForTenant($this->currentTenantId(), $key, $value);
    }

    /**
     * Explicitly persist a platform-level (global) setting.
     */
    public function setGlobal(string $key, mixed $value): Setting
    {
        return $this->setForTenant(null, $key, $value);
    }

    public function setForTenant(?int $tenantId, string $key, mixed $value): Setting
    {
        // Explicit platform/tenant writes must not be re-scoped by the dynamic
        // tenancy saving hook: without bypassing it, calling setGlobal() from a
        // tenant context would silently move the global row into that tenant.
        $manager = app(TenantManager::class);

        $row = $manager->bypass(function () use ($tenantId, $key, $value) {
            return Setting::query()->withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $this->normalizeValue($value)]
            );
        });

        $this->flush();

        return $row;
    }

    /**
     * Drop cached values (called by the Setting model hooks after writes).
     */
    public function flush(): void
    {
        $this->memo = [];
    }

    protected function normalizeValue(mixed $value): mixed
    {
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return $value;
    }
}
