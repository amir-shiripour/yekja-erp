<?php

declare(strict_types=1);

namespace Modules\Workflows\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Nwidart\Modules\Facades\Module;
use Throwable;

/**
 * Dynamic registry of workflow categories (modules).
 *
 * Categories are discovered automatically from the modules present under
 * Modules/ (module.json). Each module may customise its category through an
 * optional Config/workflows.php manifest:
 *
 *  [
 *      'label'              => 'پیامک (SMS)',
 *      'description'        => '...',
 *      'settings_permission'=> 'sms.settings.manage',
 *      'settings_route'     => 'user.sms.settings.index',
 *      'defaults'           => SmsWorkflowDefaults::class, // optional provider
 *      'url_prefixes'       => ['user/sms'],
 *      'order'              => 55,
 *      'classifiers'        => [
 *          'exact_keys'      => [],
 *          'key_prefixes'    => ['sms_'],
 *          'trigger_types'   => [],
 *          'event_prefixes'  => ['sms_'],
 *          'action_types'    => ['SEND_SMS'],
 *      ],
 *  ]
 *
 * Modules without a manifest are still registered automatically (label from
 * the permission catalog / module title resolver, conventional settings
 * permission & route detection, conventional defaults provider detection and
 * slug-based classifier prefixes). Adding a new module therefore requires no
 * change in the Workflows module.
 */
class WorkflowModuleRegistry
{
    public const GENERAL = 'general';

    public const BOOKING = 'booking';
    public const CLIENTS = 'clients';
    public const CLIENT_CALLS = 'clientcalls';
    public const TASKS = 'tasks';
    public const FOLLOW_UPS = 'followups';
    public const SERVICES = 'services';
    public const RESELLER_HUB = 'resellerhub';
    public const CONTRACT_FORGE = 'contractforge';
    public const SALES = 'sales';
    public const SMS = 'sms';

    /**
     * Discovered module metadata cache (per process / request).
     *
     * @var array<string, array<string, mixed>>|null
     */
    protected static ?array $modules = null;

    /**
     * @var array<string, array<int, array<string, mixed>>>
     */
    protected static array $defaultDefinitionsCache = [];

    public static function flush(): void
    {
        static::$modules = null;
        static::$defaultDefinitionsCache = [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return static::discover();
    }

    public static function exists(string $slug): bool
    {
        return isset(static::discover()[$slug]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $slug): ?array
    {
        return static::discover()[$slug] ?? null;
    }

    public static function label(string $slug): string
    {
        $modules = static::discover();

        return $modules[$slug]['label'] ?? $modules[self::GENERAL]['label'];
    }

    /**
     * Options for select inputs (slug => label).
     *
     * @param array<int, string|null> $include Additional slugs that must be
     *                                         present even when unavailable
     *                                         (e.g. the current value while editing).
     * @return array<string, string>
     */
    public static function options(array $include = []): array
    {
        $options = [];

        foreach (static::discover() as $slug => $meta) {
            if ($slug === self::GENERAL || static::isAvailable($slug) || in_array($slug, $include, true)) {
                $options[$slug] = $meta['label'];
            }
        }

        return $options;
    }

    /**
     * Whether the owning module is installed/enabled for the current context
     * (global status + tenant subscription when a tenant is active).
     */
    public static function isAvailable(string $slug): bool
    {
        $meta = static::get($slug);
        if ($meta === null) {
            return false;
        }

        $moduleName = $meta['module'] ?? null;
        if ($moduleName === null) {
            return true;
        }

        try {
            if (class_exists(Module::class) && static::hasBootedApplication()) {
                $module = Module::find($moduleName);
                if ($module !== null) {
                    return (bool) $module->isEnabled();
                }
            }
        } catch (Throwable) {
            return false;
        }

        // When the module manager is unavailable (e.g. isolated unit tests),
        // fall back to "available" so the registry stays usable.
        return true;
    }

    /**
     * Registered modules that are currently available, ordered for display.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function available(): array
    {
        return array_filter(
            static::discover(),
            static fn (array $meta, string $slug): bool => $slug === self::GENERAL || static::isAvailable($slug),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public static function isSuperAdmin(?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        try {
            return method_exists($user, 'hasRole') && $user->hasRole('super-admin');
        } catch (Throwable) {
            return false;
        }
    }

    public static function userCan(?Authenticatable $user, ?string $permission): bool
    {
        if ($permission === null || $permission === '') {
            return false;
        }

        if ($user === null) {
            return false;
        }

        try {
            return (bool) $user->can($permission);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Permission guarding the dedicated automation list page of a module.
     * Registered in PermissionCatalog and in the Workflows module installer.
     */
    public static function pagePermission(string $module): string
    {
        return 'workflows.' . strtolower($module) . '.view';
    }

    /**
     * @return array<int, string>
     */
    public static function pagePermissions(): array
    {
        return array_values(array_map(
            static fn (string $slug): string => static::pagePermission($slug),
            array_keys(array_filter(
                static::discover(),
                static fn (array $meta, string $slug): bool => $slug !== self::GENERAL && ! empty($meta['automation_view']),
                ARRAY_FILTER_USE_BOTH
            ))
        ));
    }

    /**
     * Viewing a module's workflows: dedicated page permission, global workflow
     * viewers/managers, or managers of that module's settings.
     */
    public static function canView(string $module, ?Authenticatable $user): bool
    {
        if (! static::exists($module) || ! static::isAvailable($module) || $user === null) {
            return false;
        }

        if (static::isSuperAdmin($user)) {
            return true;
        }

        if (static::userCan($user, static::pagePermission($module))
            || static::userCan($user, 'workflows.view')
            || static::userCan($user, 'workflows.manage')) {
            return true;
        }

        $settingsPermission = static::get($module)['settings_permission'] ?? null;

        return static::userCan($user, $settingsPermission);
    }

    /**
     * Enabling/disabling a workflow requires workflow edit permissions.
     */
    public static function canToggle(string $module, ?Authenticatable $user): bool
    {
        if (! static::exists($module) || ! static::isAvailable($module) || $user === null) {
            return false;
        }

        return static::isSuperAdmin($user)
            || static::userCan($user, 'workflows.manage')
            || static::userCan($user, 'workflows.edit');
    }

    /**
     * Resetting a workflow to its default definition is destructive and
     * therefore reserved to workflow managers.
     */
    public static function canReset(string $module, ?Authenticatable $user): bool
    {
        if (! static::exists($module) || ! static::isAvailable($module) || $user === null) {
            return false;
        }

        return static::isSuperAdmin($user) || static::userCan($user, 'workflows.manage');
    }

    /**
     * Default workflow definitions of a module (empty when the module ships no
     * defaults or its provider class is not loadable).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultDefinitions(string $module): array
    {
        if (isset(static::$defaultDefinitionsCache[$module])) {
            return static::$defaultDefinitionsCache[$module];
        }

        $provider = static::get($module)['defaults'] ?? null;

        if ($provider === null || ! is_string($provider) || ! class_exists($provider) || ! is_subclass_of($provider, WorkflowDefaultsProvider::class)) {
            return static::$defaultDefinitionsCache[$module] = [];
        }

        try {
            return static::$defaultDefinitionsCache[$module] = $provider::definitions();
        } catch (Throwable) {
            return static::$defaultDefinitionsCache[$module] = [];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function defaultDefinition(string $module, string $key): ?array
    {
        foreach (static::defaultDefinitions($module) as $definition) {
            if (($definition['key'] ?? null) === $key) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public static function defaultKeys(string $module): array
    {
        return array_values(array_filter(array_map(
            static fn (array $definition): ?string => isset($definition['key']) ? (string) $definition['key'] : null,
            static::defaultDefinitions($module)
        )));
    }

    public static function settingsUrl(string $module): ?string
    {
        $route = static::get($module)['settings_route'] ?? null;

        if ($route === null) {
            return null;
        }

        try {
            if (static::hasBootedApplication() && class_exists(Route::class) && Route::has($route)) {
                return route($route);
            }
        } catch (Throwable) {
        }

        return null;
    }

    /**
     * Try to detect the module category from the current request (route name
     * or URL prefix). Useful for embedding `<livewire:workflows.module-panel />`
     * without hardcoding the module slug.
     */
    public static function detectFromRequest(): ?string
    {
        if (! static::hasBootedApplication() || ! app()->bound('request')) {
            return null;
        }

        try {
            $request = request();
            $routeName = (string) ($request->route()?->getName() ?? '');
            $path = strtolower(trim($request->path(), '/'));

            foreach (static::discover() as $slug => $meta) {
                if ($slug === self::GENERAL) {
                    continue;
                }

                $settingsRoute = $meta['settings_route'] ?? null;
                if ($routeName !== '' && $settingsRoute !== null && $routeName === $settingsRoute) {
                    return $slug;
                }

                foreach ($meta['url_prefixes'] ?? [] as $prefix) {
                    $prefix = strtolower(trim((string) $prefix, '/'));
                    if ($prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix . '/'))) {
                        return $slug;
                    }
                }
            }
        } catch (Throwable) {
        }

        return null;
    }

    /**
     * Deterministic classifier used for newly created workflows and for
     * backfilling existing rows. Rules come from the discovered module
     * manifests (plus conventional slug prefixes), so new modules participate
     * automatically.
     *
     * The migration contains an equivalent self-contained copy so it never
     * depends on application code.
     *
     * @param array<int, string> $triggerTypes
     * @param array<int, string> $eventKeys
     * @param array<int, string> $actionTypes
     */
    public static function classify(
        string $key,
        array $triggerTypes = [],
        array $eventKeys = [],
        array $actionTypes = []
    ): string {
        $modules = static::discover();
        $key = strtolower(trim($key));

        // 1) Exact key matches
        foreach ($modules as $slug => $meta) {
            foreach ($meta['classifiers']['exact_keys'] ?? [] as $exact) {
                if ($key === strtolower(trim((string) $exact))) {
                    return $slug;
                }
            }
        }

        // 2) Key prefixes (longest prefix wins)
        $keyPrefixes = [];
        foreach ($modules as $slug => $meta) {
            foreach ($meta['classifiers']['key_prefixes'] ?? [] as $prefix) {
                $prefix = strtolower(trim((string) $prefix));
                if ($prefix !== '') {
                    $keyPrefixes[] = [$prefix, $slug];
                }
            }
        }
        usort($keyPrefixes, static fn (array $a, array $b): int => strlen($b[0]) <=> strlen($a[0]));

        foreach ($keyPrefixes as [$prefix, $slug]) {
            if (str_starts_with($key, $prefix)) {
                return $slug;
            }
        }

        // 3) Trigger types
        $triggerMap = [];
        foreach ($modules as $slug => $meta) {
            foreach ($meta['classifiers']['trigger_types'] ?? [] as $type) {
                $type = strtoupper(trim((string) $type));
                if ($type !== '') {
                    $triggerMap[] = [$type, $slug];
                }
            }
        }
        usort($triggerMap, static fn (array $a, array $b): int => strlen($b[0]) <=> strlen($a[0]));

        foreach ($triggerTypes as $type) {
            $type = strtoupper(trim((string) $type));
            foreach ($triggerMap as [$candidate, $slug]) {
                if ($type === $candidate || str_starts_with($type, rtrim($candidate, '_') . '_')) {
                    return $slug;
                }
            }
        }

        // 4) Event key prefixes (longest prefix wins)
        $eventPrefixes = [];
        foreach ($modules as $slug => $meta) {
            foreach ($meta['classifiers']['event_prefixes'] ?? [] as $prefix) {
                $prefix = strtolower(trim((string) $prefix));
                if ($prefix !== '') {
                    $eventPrefixes[] = [$prefix, $slug];
                }
            }
        }
        usort($eventPrefixes, static fn (array $a, array $b): int => strlen($b[0]) <=> strlen($a[0]));

        foreach ($eventKeys as $eventKey) {
            $eventKey = strtolower(trim((string) $eventKey));
            if ($eventKey === '') {
                continue;
            }
            foreach ($eventPrefixes as [$prefix, $slug]) {
                if (str_starts_with($eventKey, $prefix)) {
                    return $slug;
                }
            }
        }

        // 5) Stage action types
        $actionMap = [];
        foreach ($modules as $slug => $meta) {
            foreach ($meta['classifiers']['action_types'] ?? [] as $type) {
                $type = strtoupper(trim((string) $type));
                if ($type !== '') {
                    $actionMap[] = [$type, $slug];
                }
            }
        }
        usort($actionMap, static fn (array $a, array $b): int => strlen($b[0]) <=> strlen($a[0]));

        foreach ($actionTypes as $actionType) {
            $actionType = strtoupper(trim((string) $actionType));
            foreach ($actionMap as [$candidate, $slug]) {
                if ($actionType === $candidate || str_starts_with($actionType, rtrim($candidate, '_') . '_')) {
                    return $slug;
                }
            }
        }

        return self::GENERAL;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected static function discover(): array
    {
        if (static::$modules !== null) {
            return static::$modules;
        }

        $modules = [
            self::GENERAL => [
                'label' => 'عمومی',
                'description' => 'گردش‌کارهای عمومی که به ماژول مشخصی متصل نیستند',
                'module' => null,
                'slug' => self::GENERAL,
                'settings_permission' => null,
                'settings_route' => null,
                'defaults' => null,
                'order' => 999,
                'url_prefixes' => [],
                'classifiers' => [
                    'exact_keys' => [],
                    'key_prefixes' => [],
                    'trigger_types' => [],
                    'event_prefixes' => [],
                    'action_types' => [],
                ],
            ],
        ];

        foreach (static::moduleManifestPaths() as $manifestPath) {
            $moduleDir = dirname($manifestPath);
            $json = json_decode((string) file_get_contents($manifestPath), true);
            if (! is_array($json)) {
                continue;
            }

            $name = (string) ($json['name'] ?? basename($moduleDir));
            $slug = strtolower((string) ($json['alias'] ?? $name));

            // The Workflows module is the engine itself, not a category.
            if ($slug === 'workflows' || $name === 'Workflows') {
                continue;
            }

            $config = static::loadModuleConfig($moduleDir);
            if (($config['enabled'] ?? true) === false) {
                continue;
            }

            $modules[$slug] = static::buildModuleMeta($name, $slug, $json, $config);
        }

        uasort($modules, static function (array $a, array $b): int {
            return [$a['order'], $a['slug']] <=> [$b['order'], $b['slug']];
        });

        return static::$modules = $modules;
    }

    /**
     * @return array<int, string>
     */
    protected static function moduleManifestPaths(): array
    {
        $paths = glob(dirname(__DIR__, 2) . '/*/module.json');

        return is_array($paths) ? $paths : [];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function loadModuleConfig(string $moduleDir): array
    {
        // This project contains both `Config/` and `config/` module folders.
        // Linux filesystems are case-sensitive, so check both spellings; this
        // makes manifests portable regardless of how a module was created.
        $candidates = [
            $moduleDir . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'workflows.php',
            $moduleDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'workflows.php',
        ];

        foreach ($candidates as $path) {
            if (! is_file($path)) {
                continue;
            }

            try {
                $config = require $path;

                return is_array($config) ? $config : [];
            } catch (Throwable) {
                return [];
            }
        }

        return [];
    }

    /**
     * @param array<string, mixed> $json
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    protected static function buildModuleMeta(string $name, string $slug, array $json, array $config): array
    {
        $alias = strtolower(str_replace('-', '_', (string) ($json['alias'] ?? $slug)));
        $baseSlug = strtolower(str_replace('-', '_', $slug));
        $nameLower = strtolower($name);

        $classifiers = (array) ($config['classifiers'] ?? []);

        $keyPrefixes = array_values(array_unique(array_filter(array_merge(
            array_map('strtolower', (array) ($classifiers['key_prefixes'] ?? [])),
            [$baseSlug . '_', $alias . '_', $nameLower . '_']
        ))));

        $eventPrefixes = array_values(array_unique(array_filter(array_merge(
            array_map('strtolower', (array) ($classifiers['event_prefixes'] ?? [])),
            [$baseSlug . '_', $alias . '_']
        ))));

        $triggerTypes = array_values(array_unique(array_filter(array_merge(
            array_map(static fn ($t): string => strtoupper(trim((string) $t)), (array) ($classifiers['trigger_types'] ?? [])),
            [strtoupper($baseSlug), strtoupper($alias)]
        ))));

        $actionTypes = array_values(array_unique(array_filter(
            array_map(static fn ($t): string => strtoupper(trim((string) $t)), (array) ($classifiers['action_types'] ?? []))
        )));

        $exactKeys = array_values(array_unique(array_filter(
            array_map(static fn ($k): string => strtolower(trim((string) $k)), (array) ($classifiers['exact_keys'] ?? []))
        )));

        $urlPrefixes = $config['url_prefixes'] ?? null;
        if (! is_array($urlPrefixes)) {
            $urlPrefixes = ['user/' . $baseSlug, $baseSlug];
            if ($alias !== $baseSlug) {
                $urlPrefixes[] = 'user/' . $alias;
                $urlPrefixes[] = $alias;
            }
        }
        $urlPrefixes = array_values(array_unique(array_filter(array_map(
            static fn ($p): string => strtolower(trim((string) $p, '/')),
            $urlPrefixes
        ))));

        $order = $config['order'] ?? (500 + (int) ($json['priority'] ?? 0));

        return [
            'label' => static::resolveModuleLabel($slug, $name, $json, $config),
            'description' => (string) ($config['description'] ?? ($json['description'] ?? '')),
            'module' => $name,
            'slug' => $slug,
            'settings_permission' => static::resolveSettingsPermission($slug, $alias, $nameLower, $config),
            'settings_route' => static::resolveSettingsRoute($slug, $alias, $config),
            // Dedicated, module-owned automation list page. Each module ships
            // its own view under resources/views/user/automation/index.blade.php
            // and optionally an admin-pro theme override.
            'automation_view' => isset($config['automation_view']) && is_string($config['automation_view'])
                ? $config['automation_view']
                : null,
            'automation_route' => isset($config['automation_route']) && is_string($config['automation_route'])
                ? $config['automation_route']
                : null,
            'defaults' => static::resolveDefaultsProvider($name, $config),
            'order' => (int) $order,
            'url_prefixes' => $urlPrefixes,
            'classifiers' => [
                'exact_keys' => $exactKeys,
                'key_prefixes' => $keyPrefixes,
                'trigger_types' => $triggerTypes,
                'event_prefixes' => $eventPrefixes,
                'action_types' => $actionTypes,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $json
     * @param array<string, mixed> $config
     */
    protected static function resolveModuleLabel(string $slug, string $name, array $json, array $config): string
    {
        $label = $config['label'] ?? null;
        if (is_string($label) && trim($label) !== '') {
            return trim($label);
        }

        try {
            if (static::hasBootedApplication()
                && app()->bound('modules')
                && class_exists(\Modules\ResellerHub\App\Services\Support\ModuleTitleResolver::class)) {
                $resolved = app(\Modules\ResellerHub\App\Services\Support\ModuleTitleResolver::class)->resolve($slug);
                if (is_string($resolved) && trim($resolved) !== '') {
                    return trim($resolved);
                }
            }
        } catch (Throwable) {
        }

        // Fallback: PermissionCatalog group title (works without a booted app).
        if (class_exists(\App\Support\PermissionCatalog::class)) {
            try {
                $cleanSlug = str_replace(['-', '_', ' '], '', strtolower($slug));
                foreach (\App\Support\PermissionCatalog::groups() as $key => $group) {
                    $cleanKey = str_replace(['-', '_', ' '], '', strtolower((string) $key));
                    if ($cleanKey === $cleanSlug && ! empty($group['title'])) {
                        return (string) $group['title'];
                    }
                    foreach ((array) ($group['matchers'] ?? []) as $matcher) {
                        $matcher = (string) $matcher;
                        if ($matcher === '') {
                            continue;
                        }
                        $matcherClean = str_replace(['.', '-', '_'], '', strtolower($matcher));
                        $matcherBase = rtrim(strtolower($matcher), '._-');
                        if ($matcherClean === $cleanSlug || $matcherBase === strtolower($slug)) {
                            return (string) $group['title'];
                        }
                    }
                }
            } catch (Throwable) {
            }
        }

        return (string) ($json['name'] ?? ucfirst($slug));
    }

    /**
     * Permission names known to the current installation.
     *
     * Uses the catalogue's helper when available and otherwise reads the
     * permissions table, so this registry works with installations whose
     * PermissionCatalog only exposes groups()/translate() (the shipped
     * version) without modifying permission code.
     *
     * @return array<int, string>
     */
    protected static function catalogPermissions(): array
    {
        if (class_exists(\App\Support\PermissionCatalog::class) && method_exists(\App\Support\PermissionCatalog::class, 'all')) {
            try {
                return \App\Support\PermissionCatalog::all();
            } catch (Throwable) {
            }
        }

        if (static::hasBootedApplication() && class_exists(\Spatie\Permission\Models\Permission::class)) {
            try {
                return \Spatie\Permission\Models\Permission::query()->pluck('name')->all();
            } catch (Throwable) {
            }
        }

        return [];
    }

    /**
     * @param array<string, mixed> $config
     */
    protected static function resolveSettingsPermission(string $slug, string $alias, string $nameLower, array $config): ?string
    {
        if (array_key_exists('settings_permission', $config)) {
            return $config['settings_permission'] !== null ? (string) $config['settings_permission'] : null;
        }

        $catalog = static::catalogPermissions();

        if ($catalog === []) {
            return null;
        }

        $variants = array_values(array_unique([
            $slug,
            str_replace('-', '_', $slug),
            str_replace('_', '-', $slug),
            $alias,
            str_replace('_', '-', $alias),
            $nameLower,
        ]));

        foreach ($variants as $variant) {
            foreach (["{$variant}.settings.manage", "{$variant}.manage", "{$variant}.view"] as $candidate) {
                if (in_array($candidate, $catalog, true)) {
                    return $candidate;
                }
            }
        }

        // Match "<prefix>.settings.manage" where prefix starts with the slug.
        foreach ($variants as $variant) {
            foreach ($catalog as $permission) {
                if (str_starts_with($permission, $variant . '.settings.')) {
                    return $permission;
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $config
     */
    protected static function resolveSettingsRoute(string $slug, string $alias, array $config): ?string
    {
        if (array_key_exists('settings_route', $config)) {
            return $config['settings_route'] !== null ? (string) $config['settings_route'] : null;
        }

        if (! static::hasBootedApplication() || ! app()->bound('router')) {
            return null;
        }

        $candidates = [];
        foreach (array_values(array_unique([$slug, $alias])) as $variant) {
            $candidates[] = "user.{$variant}.settings.edit";
            $candidates[] = "user.{$variant}.settings.index";
            $candidates[] = "{$variant}.settings.edit";
            $candidates[] = "{$variant}.settings.index";
            $candidates[] = "user.{$variant}.settings";
            $candidates[] = "{$variant}.settings";
            $candidates[] = "user.settings.{$variant}.index";
            $candidates[] = "user.settings.{$variant}.edit";
        }

        foreach (array_values(array_unique($candidates)) as $candidate) {
            try {
                if (Route::has($candidate)) {
                    return $candidate;
                }
            } catch (Throwable) {
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $config
     * @return class-string<WorkflowDefaultsProvider>|null
     */
    protected static function resolveDefaultsProvider(string $name, array $config): ?string
    {
        if (array_key_exists('defaults', $config)) {
            $configured = $config['defaults'];

            return is_string($configured) && $configured !== '' ? $configured : null;
        }

        $candidates = [
            "Modules\\{$name}\\Support\\{$name}WorkflowDefaults",
            "Modules\\{$name}\\App\\Support\\{$name}WorkflowDefaults",
            "Modules\\{$name}\\Support\\WorkflowDefaults",
            "Modules\\{$name}\\App\\Support\\WorkflowDefaults",
        ];

        foreach (array_unique($candidates) as $candidate) {
            if (class_exists($candidate) && is_subclass_of($candidate, WorkflowDefaultsProvider::class)) {
                return $candidate;
            }
        }

        return null;
    }

    protected static function hasBootedApplication(): bool
    {
        if (! function_exists('app')) {
            return false;
        }

        try {
            $app = app();

            return is_object($app) && method_exists($app, 'bound') && $app->bound('router');
        } catch (Throwable) {
            return false;
        }
    }
}
