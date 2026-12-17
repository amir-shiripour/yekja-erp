<?php

declare(strict_types=1);

namespace App\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Single source of truth for platform (infrastructure) modules.
 *
 * Platform modules are always active for every tenant, can never be sold in
 * packages, and their panels are visible only to the platform operator while
 * impersonating a tenant.
 */
final class PlatformModuleRegistry
{
    public const SETTING_KEY = 'platform_modules';

    /** @var array<int, string> */
    public const DEFAULT_MODULES = ['workflows', 'sms', 'contentforge'];

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    /** @return array<int, string> */
    public static function defaults(): array
    {
        return self::DEFAULT_MODULES;
    }

    /** @return array<int, string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $slugs = null;

        try {
            // Single primary-key/unique lookup; the try/catch already covers a
            // missing settings table, so no extra Schema::hasTable() query.
            $raw = DB::table('settings')->where('key', self::SETTING_KEY)->value('value');
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $slugs = $decoded;
                }
            }
        } catch (Throwable) {
            $slugs = null;
        }

        // An empty/blank stored value means "never configured" (or a broken save
        // on another environment) — fall back to the platform defaults so
        // infrastructure modules such as ContentForge never silently disappear.
        if ($slugs === null || $slugs === []) {
            $slugs = self::DEFAULT_MODULES;
        }

        return self::$cache = self::normalize($slugs);
    }

    /**
     * @param array<int, mixed> $slugs
     * @return array<int, string>
     */
    public static function normalize(array $slugs): array
    {
        $out = [];
        foreach ($slugs as $slug) {
            if (!is_string($slug) && !is_numeric($slug)) {
                continue;
            }
            $value = strtolower(trim((string) $slug));
            if ($value !== '' && preg_match('/^[a-z0-9._-]+$/', $value)) {
                $out[] = $value;
            }
        }

        return array_values(array_unique($out));
    }

    public static function isPlatform(string $slug): bool
    {
        $normalized = strtolower(trim($slug));

        return $normalized !== '' && in_array($normalized, self::all(), true);
    }

    /**
     * @param array<int, mixed> $slugs
     * @return array<int, string>
     */
    public static function set(array $slugs): array
    {
        $normalized = self::normalize($slugs);

        try {
            $now = now();
            // One atomic upsert (ON DUPLICATE KEY UPDATE) instead of exists + update/insert.
            DB::table('settings')->upsert(
                [[
                    'key' => self::SETTING_KEY,
                    'value' => json_encode($normalized, JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['key'],
                ['value', 'updated_at']
            );
        } catch (Throwable $e) {
            // Keep in-memory value for this request even if persistence fails,
            // but leave a trace so a broken settings table on a server is visible.
            try {
                Log::warning('[PlatformModuleRegistry] Failed to persist platform_modules: ' . $e->getMessage());
            } catch (Throwable) {
            }
        }

        self::$cache = $normalized;
        TenantModuleActivator::flushTenantCache();

        return $normalized;
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    /**
     * Permission prefix that belongs to a module slug.
     */
    public static function prefixForSlug(string $slug): string
    {
        $normalized = strtolower(trim($slug));

        $map = [
            'contentforge' => 'content.',
        ];

        return $map[$normalized] ?? ($normalized . '.');
    }

    /**
     * All permission prefixes owned by the currently selected platform modules.
     *
     * @return array<int, string>
     */
    public static function permissionPrefixes(): array
    {
        $prefixes = [];
        foreach (self::all() as $slug) {
            $prefixes[] = self::prefixForSlug($slug);
        }

        return array_values(array_unique($prefixes));
    }

    public static function isPlatformPermission(string $ability): bool
    {
        foreach (self::permissionPrefixes() as $prefix) {
            if (str_starts_with($ability, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
