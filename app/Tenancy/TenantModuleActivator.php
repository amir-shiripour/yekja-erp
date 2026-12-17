<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Nwidart\Modules\Activators\FileActivator;
use Nwidart\Modules\Module;

class TenantModuleActivator extends FileActivator
{
    /**
     * In-memory cache of tenant active modules for the current request.
     *
     * @var array<int, array<string>>
     */
    protected static array $tenantModulesCache = [];

    /**
     * Core system modules that are always active regardless of tenant subscription.
     *
     * @var array<string>
     */
    protected array $systemModules = [
        'core',
        'settings',
        'usermanagement',
        'user-management',
        'notifications',
    ];

    /**
     * Parsed modules_statuses.json for the current process (null = not loaded yet).
     *
     * @var array<string, mixed>|null
     */
    protected ?array $parsedStatuses = null;

    /**
     * Determine whether the given status matches the module status.
     */
    public function hasStatus(Module $module, bool $status): bool
    {
        $lowerName = strtolower($module->getLowerName() ?: $module->getName());
        $isCoreOrPlatform = in_array($lowerName, $this->systemModules, true)
            || PlatformModuleRegistry::isPlatform($lowerName);

        // 1. Check if globally enabled in modules_statuses.json
        $isGloballyEnabled = parent::hasStatus($module, true);

        // If module is disabled globally, it is never enabled for anyone.
        if (!$isGloballyEnabled) {
            // modules_statuses.json is git-ignored, so on a freshly transferred
            // server the file (or an entry in it) can be missing. Infrastructure
            // modules must still boot unless they are explicitly set to false.
            if ($isCoreOrPlatform && !$this->isExplicitlyDisabled($module)) {
                $isGloballyEnabled = true;
            } else {
                return $status === false;
            }
        }

        // 2. Always allow core system modules and platform (infrastructure) modules
        if ($isCoreOrPlatform) {
            return $status === true;
        }

        // 3. Check current tenant context
        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);
        $tenant = $tenantManager->getTenant() ?? (auth()->check() ? auth()->user()->tenant : null);

        if ($tenant) {
            $activeSlugs = $this->getTenantActiveSlugs($tenant);
            $isTenantActive = in_array($lowerName, $activeSlugs, true);

            return $status === $isTenantActive;
        }

        // 4. Central system context (no tenant) -> global status
        return $status === true;
    }

    /**
     * Is the module explicitly set to false in modules_statuses.json?
     *
     * Missing file or missing entry returns false (i.e. not explicitly disabled).
     */
    protected function isExplicitlyDisabled(Module $module): bool
    {
        if ($this->parsedStatuses === null) {
            $this->parsedStatuses = [];

            $file = (string) config('modules.activators.tenant.statuses-file', base_path('modules_statuses.json'));
            if ($file !== '' && is_file($file)) {
                $raw = @file_get_contents($file);
                if (is_string($raw) && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $this->parsedStatuses = $decoded;
                    }
                }
            }
        }

        $statuses = $this->parsedStatuses;

        $candidates = array_filter([
            $module->getName(),
            $module->getLowerName(),
            $module->getStudlyName(),
            $module->getSnakeName(),
        ]);

        foreach ($candidates as $key) {
            if (array_key_exists($key, $statuses)) {
                return $statuses[$key] === false;
            }
        }

        return false;
    }

    /**
     * Get active module slugs for tenant with memoization.
     */
    protected function getTenantActiveSlugs(Tenant $tenant): array
    {
        $tenantId = (int) $tenant->id;

        if (!isset(static::$tenantModulesCache[$tenantId])) {
            static::$tenantModulesCache[$tenantId] = $tenant->activeModuleSlugs();
        }

        return static::$tenantModulesCache[$tenantId];
    }

    /**
     * Flush in-memory tenant modules cache.
     */
    public static function flushTenantCache(?int $tenantId = null): void
    {
        if ($tenantId !== null) {
            unset(static::$tenantModulesCache[$tenantId]);
        } else {
            static::$tenantModulesCache = [];
        }
    }
}
