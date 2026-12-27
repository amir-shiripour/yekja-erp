<?php

declare(strict_types=1);

namespace App\Support;

use Modules\ResellerHub\App\Models\ResellerSetting;
use Throwable;

/**
 * Resolves tenant branding for standalone tenant-landing pages (auth screens).
 * Returns: tenant, brandTitle, brandLogoUrl, brandColor, themeColor.
 */
final class TenantBranding
{
    /**
     * @return array{tenant: ?object, brandTitle: string, brandLogoUrl: ?string, brandColor: ?string, themeColor: string}
     */
    public static function resolve(?object $tenant = null, ?string $brandLogoUrl = null, ?string $brandColor = null): array
    {
        if (!$tenant) {
            try {
                $tm = app(\App\Tenancy\TenantManager::class);
                $tenant = $tm->hasTenant() ? $tm->getTenant() : null;
            } catch (Throwable) {
                $tenant = null;
            }
        }

        $branding = $tenant && is_array($tenant->branding) ? $tenant->branding : [];

        $brandTitle = trim((string) ($branding['brand_title'] ?? ''));
        if ($brandTitle === '') {
            $brandTitle = trim((string) ($tenant?->name ?? ''));
        }
        if ($brandTitle === '') {
            $brandTitle = (string) config('app.name', 'سامانه');
        }

        if (!$brandLogoUrl) {
            $brandLogo = trim((string) ($branding['brand_logo'] ?? ''));
            if ($brandLogo !== '') {
                $brandLogoUrl = preg_match('#^https?://#i', $brandLogo) ? $brandLogo : asset('storage/' . ltrim($brandLogo, '/'));
            }
        }
        if (!$brandLogoUrl && $tenant) {
            try {
                $portalAppearance = app(\Modules\Clients\App\Services\ClientPortalConfigService::class)->appearance();
                $portalLogo = trim((string) ($portalAppearance['logo_url'] ?? ''));
                if ($portalLogo !== '') {
                    $brandLogoUrl = str_starts_with($portalLogo, '/') && !str_starts_with($portalLogo, '//')
                        ? url($portalLogo)
                        : $portalLogo;
                }
            } catch (Throwable) {
            }
        }

        if ($tenant?->reseller_id) {
            try {
                $landingColor = trim((string) (ResellerSetting::getLandingConfig((int) $tenant->reseller_id)['landing_primary_color'] ?? ''));
                if (preg_match('/^#[0-9a-fA-F]{6}$/', $landingColor)) {
                    $brandColor = $landingColor;
                }
            } catch (Throwable) {
            }
        }
        if (!$brandColor) {
            $tenantColor = trim((string) ($branding['brand_primary_color'] ?? ''));
            $brandColor = preg_match('/^#[0-9a-fA-F]{6}$/', $tenantColor) ? $tenantColor : null;
        }

        return [
            'tenant' => $tenant,
            'brandTitle' => $brandTitle,
            'brandLogoUrl' => $brandLogoUrl,
            'brandColor' => $brandColor,
            'themeColor' => $brandColor ?: '#0ea5e9',
        ];
    }
}
