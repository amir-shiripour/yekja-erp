<?php

declare(strict_types=1);

namespace App\Tenancy\PublicSite;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingSetting;
use Modules\Booking\Services\BookingEngine;
use Modules\ResellerHub\App\Enums\QuotaKey;
use Modules\ResellerHub\App\Services\TenantQuotaService;
use Throwable;

/**
 * Resolves what the public tenant website (booking pages + future shop) may show.
 *
 * Every module section has a status:
 *  - active      : the module section is fully usable
 *  - module_off  : the tenant does not have the module
 *  - feature_off : the module exists but the online feature is disabled for the tenant
 *  - global_off  : online booking is disabled in booking settings
 *  - quota_full  : the tenant reached the appointments quota
 *  - empty       : no bookable service/provider exists yet
 *
 * The public page is always reachable. Callers must not redirect away; they
 * only hide or disable the section that is not active.
 */
class PublicSiteContext
{
    public const ACTIVE = 'active';
    public const MODULE_OFF = 'module_off';
    public const FEATURE_OFF = 'feature_off';
    public const GLOBAL_OFF = 'global_off';
    public const QUOTA_FULL = 'quota_full';
    public const EMPTY = 'empty';

    public function __construct(
        protected TenantManager $tenantManager,
        protected TenantQuotaService $quotaService,
    ) {
    }

    public function tenant(): ?Tenant
    {
        return $this->tenantManager->hasTenant() ? $this->tenantManager->getTenant() : null;
    }

    public function hasModule(string $slug): bool
    {
        $tenant = $this->tenant();

        return $tenant ? $tenant->hasModule($slug) : true;
    }

    /**
     * Status of the booking section for the current tenant.
     */
    public function bookingStatus(): string
    {
        try {
            $tenant = $this->tenant();

            if ($tenant && !$tenant->hasModule('booking')) {
                return self::MODULE_OFF;
            }

            if ($tenant && !$this->quotaService->hasFeature($tenant, QuotaKey::OnlineBooking)) {
                return self::FEATURE_OFF;
            }

            $settings = BookingSetting::current();
            if (!$settings->global_online_booking_enabled) {
                return self::GLOBAL_OFF;
            }

            if ($tenant && !$this->quotaService->hasRemainingQuota($tenant, QuotaKey::Appointments)) {
                return self::QUOTA_FULL;
            }

            if (!$this->hasBookableService()) {
                return self::EMPTY;
            }
        } catch (Throwable) {
            return self::EMPTY;
        }

        return self::ACTIVE;
    }

    public function isBookingActive(): bool
    {
        return $this->bookingStatus() === self::ACTIVE;
    }

    /**
     * Status of the shop section. In this phase only the module gate is applied.
     */
    public function marketStatus(): string
    {
        try {
            if (!$this->hasModule('market')) {
                return self::MODULE_OFF;
            }
        } catch (Throwable) {
            return self::MODULE_OFF;
        }

        return self::ACTIVE;
    }

    /**
     * Data contract for the shop section (UI comes in a later phase).
     *
     * @return array{key: string, title: string, status: string, enabled: bool, url: ?string}
     */
    public function marketSection(): array
    {
        $status = $this->marketStatus();
        $enabled = $status === self::ACTIVE;

        return [
            'key' => 'market',
            'title' => 'فروشگاه',
            'status' => $status,
            'enabled' => $enabled,
            'url' => $enabled && app('router')->has('market.public.index')
                ? route('market.public.index')
                : null,
        ];
    }

    /**
     * Human readable reason for a non-active booking status.
     */
    public function statusMessage(string $status): string
    {
        return match ($status) {
            self::MODULE_OFF, self::FEATURE_OFF => 'رزرو آنلاین در حال حاضر برای این مجموعه فعال نیست.',
            self::GLOBAL_OFF => 'رزرو آنلاین موقتاً غیرفعال است. لطفاً بعداً تلاش کنید.',
            self::QUOTA_FULL => 'ظرفیت نوبت‌دهی این مجموعه تکمیل شده است. لطفاً تلفنی تماس بگیرید.',
            self::EMPTY => 'در حال حاضر سرویس قابل رزرو آنلاین ثبت نشده است.',
            default => '',
        };
    }

    /**
     * Unique providers that have at least one active online-bookable service.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\User>
     */
    public function onlineProviders(): \Illuminate\Support\Collection
    {
        try {
            $engine = app(BookingEngine::class);

            $services = BookingService::query()
                ->where('status', BookingService::STATUS_ACTIVE)
                ->with(['serviceProviders' => fn ($query) => $query->where('is_active', true)->with('provider.profile')])
                ->get();

            $providers = collect();
            foreach ($services as $service) {
                foreach ($service->serviceProviders as $serviceProvider) {
                    $provider = $serviceProvider->provider;
                    if (!$provider) {
                        continue;
                    }
                    if ($providers->contains('id', $provider->id)) {
                        continue;
                    }
                    if ($engine->isOnlineBookingEnabled($service->id, $serviceProvider->provider_user_id)) {
                        $providers->push($provider);
                    }
                }
            }

            return $providers->values();
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * True when the tenant has exactly one provider with online booking.
     * In this mode the provider list page is skipped and the provider is
     * preselected on the service booking page.
     */
    public function hasSingleOnlineProvider(): bool
    {
        return $this->onlineProviders()->count() === 1;
    }

    /**
     * Providers are treated as doctors when every online provider has a
     * doctor profile with a specialty or medical council number.
     */
    public function providersAreDoctors(): bool
    {
        $providers = $this->onlineProviders();

        if ($providers->isEmpty()) {
            return false;
        }

        return $providers->every(function ($provider) {
            $profile = $provider->profile ?? null;
            if (!$profile) {
                return false;
            }

            $specialty = $profile->specialty ?? null;
            $hasSpecialty = is_array($specialty)
                ? count(array_filter($specialty, fn ($item) => trim((string) $item) !== '')) > 0
                : trim((string) $specialty) !== '';

            return $hasSpecialty || trim((string) ($profile->medical_system_number ?? '')) !== '';
        });
    }

    /**
     * @return array{provider: string, providers: string}
     */
    public function providerLabels(): array
    {
        if ($this->providersAreDoctors()) {
            return ['provider' => 'پزشک', 'providers' => 'پزشکان'];
        }

        return [
            'provider' => (string) config('booking.labels.provider', 'ارائه‌دهنده'),
            'providers' => (string) config('booking.labels.providers', 'ارائه‌دهندگان'),
        ];
    }

    /**
     * Apply tenant-aware provider labels for the current request
     * (doctor vs generic provider wording).
     */
    public function applyProviderLabels(): void
    {
        $labels = $this->providerLabels();

        config([
            'booking.labels.provider' => $labels['provider'],
            'booking.labels.providers' => $labels['providers'],
        ]);
    }

    /**
     * Uses BookingEngine::isOnlineBookingEnabled() as the single source of truth,
     * so the status can never disagree with the actual per-provider rules.
     */
    protected function hasBookableService(): bool
    {
        $engine = app(BookingEngine::class);

        $services = BookingService::query()
            ->where('status', BookingService::STATUS_ACTIVE)
            ->with(['serviceProviders' => fn ($query) => $query->where('is_active', true)])
            ->get();

        foreach ($services as $service) {
            foreach ($service->serviceProviders as $serviceProvider) {
                if ($engine->isOnlineBookingEnabled($service->id, $serviceProvider->provider_user_id)) {
                    return true;
                }
            }
        }

        return false;
    }
}
