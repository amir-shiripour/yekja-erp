<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\File;
use Modules\ContentForge\Entities\ContentSetting;
use Modules\Settings\Entities\Setting;
use Throwable;

final class ViewOverrideResolver
{
    public function __construct(private ThemeManager $themeManager)
    {
    }

    private function currentTenant(): ?object
    {
        try {
            $tenantManager = app(\App\Tenancy\TenantManager::class);
            $tenant = $tenantManager->hasTenant() ? $tenantManager->getTenant() : null;
            if (!$tenant && auth()->check() && !empty(auth()->user()->tenant_id)) {
                $tenant = auth()->user()->tenant;
            }

            return $tenant;
        } catch (Throwable) {
            return null;
        }
    }

    private function tenantAppearance(string $key): ?string
    {
        $tenant = $this->currentTenant();
        if (!$tenant) {
            return null;
        }

        $settings = is_array($tenant->settings ?? null) ? $tenant->settings : [];
        $appearance = is_array($settings['appearance'] ?? null) ? $settings['appearance'] : [];
        $value = $appearance[$key] ?? null;

        return is_string($value) && $value !== '' ? strtolower($value) : null;
    }


    private ?string $siteTheme = null;

    /** Website theme key from Settings › app_theme, read once per request (every view lookup passes here). */
    private function siteTheme(): string
    {
        if ($this->siteTheme === null) {
            $theme = function_exists('get_setting') ? strtolower((string) get_setting('app_theme', '')) : '';
            $this->siteTheme = ($theme !== 'default' && preg_match('/^[a-z0-9_-]+$/', $theme)) ? $theme : '';
        }

        return $this->siteTheme;
    }

    public function isCrmView(string $viewName): bool
    {
        if (str_starts_with($viewName, 'user.') || str_starts_with($viewName, 'admin.') || str_starts_with($viewName, 'layouts.user') || str_starts_with($viewName, 'layouts.auth')) {
            return true;
        }

        if (str_contains($viewName, '::user.') || str_contains($viewName, '::livewire.admin.') || str_contains($viewName, '::admin.')) {
            return true;
        }

        try {
            $request = request();
            if ($request && ($request->is('user*') || $request->is('*/user*') || $request->is('reseller*'))) {
                return true;
            }
        } catch (Throwable) {
        }

        return false;
    }

    public function isPortalView(string $relativePath): bool
    {
        return str_starts_with($relativePath, 'clients/portal/')
            || str_starts_with($relativePath, 'clients/livewire/portal/')
            || $relativePath === 'clients/layouts/client'
            || str_starts_with($relativePath, 'booking/web/');
    }

    /**
     * بررسی می‌کند که آیا فایل override اختصاصی برای view درخواستی در تم‌های فعال وجود دارد یا خیر.
     * پشتیبانی کامل از تمامی ۲۴ ماژول سیستم و ویوهای هسته CRM.
     *
     * ورودی: 'smartbot::page.chat' یا 'accounting::invoices.index' یا 'user.dashboard' یا 'layouts.user'
     * خروجی: مسیر فایل جایگزین فیزیکی یا null
     */
    public function findOverridePath(string $viewName): ?string
    {
        if (str_contains($viewName, '::')) {
            [$namespace, $relativeView] = explode('::', $viewName, 2);
            $relativePath = $namespace . '/' . str_replace('.', '/', $relativeView);
        } else {
            $relativePath = str_replace('.', '/', $viewName);
        }

        if ($this->themeManager->isCrmOverrideEnabled()) {
            $crmTheme = $this->themeManager->getActiveCrmTheme();
            if ($crmTheme) {
                $crmOverridePath = resource_path("views/themes/{$crmTheme}/overrides/{$relativePath}.blade.php");
                if (File::exists($crmOverridePath)) {
                    return $crmOverridePath;
                }
            }
        }

        $entity = $this->themeManager->getActiveEntity();
        if ($entity && !empty($entity->theme_key)) {
            $entityTheme = strtolower((string)$entity->theme_key);
            $entityOverridePath = resource_path("views/themes/{$entityTheme}/overrides/{$relativePath}.blade.php");
            if (File::exists($entityOverridePath)) {
                return $entityOverridePath;
            }

            if (!empty($entity->module_source)) {
                $moduleSource = strtolower((string)$entity->module_source);
                $moduleOverridePath = resource_path("views/themes/{$entityTheme}/overrides/{$moduleSource}/{$relativePath}.blade.php");
                if (File::exists($moduleOverridePath)) {
                    return $moduleOverridePath;
                }
            }
        }

        $tenantWebTheme = $this->tenantAppearance('web_theme_key');
        if ($tenantWebTheme && !in_array($tenantWebTheme, ['content', 'default'], true)) {
            $tenantWebOverridePath = resource_path("views/themes/{$tenantWebTheme}/overrides/{$relativePath}.blade.php");
            if (File::exists($tenantWebOverridePath)) {
                return $tenantWebOverridePath;
            }
        }

        if (class_exists(ContentSetting::class)) {
            try {
                $defaultWebTheme = ContentSetting::getValue('general.default_theme_key');
                if (!empty($defaultWebTheme) && !in_array($defaultWebTheme, ['content', 'default'], true)) {
                    $webTheme = strtolower((string)$defaultWebTheme);
                    $webOverridePath = resource_path("views/themes/{$webTheme}/overrides/{$relativePath}.blade.php");
                    if (File::exists($webOverridePath)) {
                        return $webOverridePath;
                    }
                }
            } catch (Throwable) {
            }
        }

        // The public website theme (Settings › app_theme) may restyle shared guest views, e.g. the get-started checkout.
        $siteTheme = $this->siteTheme();
        if ($siteTheme !== '') {
            $siteOverridePath = resource_path("views/themes/{$siteTheme}/overrides/{$relativePath}.blade.php");
            if (File::exists($siteOverridePath)) {
                return $siteOverridePath;
            }
        }

        if ($this->isPortalView($relativePath)) {
            $tenantPortalTheme = $this->tenantAppearance('portal_theme_key');
            $portalTheme = $tenantPortalTheme ?: 'client-portal';
            if (!$tenantPortalTheme) {
                try {
                    if (class_exists(Setting::class)) {
                        $configured = app(\Modules\Settings\Services\TenantSettingsService::class)->get('client_portal_theme_key');
                        if (!empty($configured)) {
                            $portalTheme = strtolower((string) $configured);
                        }
                    }
                } catch (Throwable) {
                }
            }

            if ($portalTheme !== 'default') {
                $portalOverridePath = resource_path("views/themes/{$portalTheme}/overrides/{$relativePath}.blade.php");
                if (File::exists($portalOverridePath)) {
                    return $portalOverridePath;
                }
            }
        }

        $defaultOverridePath = resource_path("views/themes/default/overrides/{$relativePath}.blade.php");
        if (File::exists($defaultOverridePath)) {
            return $defaultOverridePath;
        }

        return null;
    }
}
