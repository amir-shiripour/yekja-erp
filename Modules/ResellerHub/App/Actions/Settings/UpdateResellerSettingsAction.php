<?php

namespace Modules\ResellerHub\App\Actions\Settings;

use App\Models\Module;
use App\Tenancy\PlatformModuleRegistry;
use App\Tenancy\TenantModuleActivator;
use App\Traits\FileUploadTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\ResellerHub\App\Enums\ResellerSettingKey;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;
use App\Models\Tenant;

/**
 * @noinspection SqlResolve
 */
class UpdateResellerSettingsAction
{
    use FileUploadTrait;

    /**
     * Execute the update of reseller settings and branding details.
     */
    public function execute(Reseller $reseller, array $validated, Request $request): void
    {
        $settingsData = $this->extractSettingsData($request, $validated, $reseller);
        ResellerSetting::setMany($reseller->id, $settingsData);

        // Platform (infrastructure) modules catalog is global and edited from the
        // reseller settings general tab (super-admin or reseller operator).
        if ($request->has('platform_modules_present')) {
            $selected = array_values(array_filter(array_map(
                static fn($s) => strtolower(trim((string) $s)),
                (array) $request->input('platform_modules', [])
            )));

            $dbSlugs = Module::where('installed', true)
                ->where('active', true)
                ->pluck('slug')
                ->map(static fn($s) => strtolower((string) $s))
                ->all();

            $current = PlatformModuleRegistry::all();

            // The checkbox catalog comes from the `modules` table. On another
            // server that table can be incomplete, so the catalog must also
            // include the modules already selected plus the platform defaults
            // — otherwise saving the form silently drops e.g. contentforge.
            $validSlugs = array_values(array_unique(array_filter(
                array_merge($dbSlugs, $current, PlatformModuleRegistry::defaults()),
                static fn($s) => $s !== '' && !in_array($s, ['resellerhub', 'settings', 'admin', 'core'], true)
            )));

            $clean = array_values(array_intersect($validSlugs, $selected));

            if (!empty($clean) || empty($current)) {
                PlatformModuleRegistry::set($clean);
                TenantModuleActivator::flushTenantCache();
            }
            // else: nothing selected while platform modules are configured →
            // ignore the accidental empty submit instead of wiping the registry.
        }

        $brandingData = $this->extractBrandingData($request, $validated, $reseller);
        if (!empty($brandingData)) {
            $reseller->update($brandingData);
        }

        // Flush onboarding cache for tenants of this reseller if tour settings changed
        if (
            array_key_exists(ResellerSettingKey::OnboardingTourEnabled->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourSteps->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourEnforcement->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourDisplayMode->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourCelebrationTitle->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourCelebrationMessage->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourGracePeriodDays->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourOptionalReminderEnabled->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourOptionalReminderIntervalDays->value, $settingsData) ||
            array_key_exists(ResellerSettingKey::OnboardingTourOptionalReminderMode->value, $settingsData)
        ) {
            ResellerSetting::clearRuntimeCache();
            $tenantIds = Tenant::where('reseller_id', $reseller->id)->pluck('id');
            $stateService = app(OnboardingStateService::class);
            foreach ($tenantIds as $tId) {
                $stateService->flushCache($tId);
            }
        }
    }

    /**
     * Map and normalize validated input into ResellerSetting key-value pairs.
     */
    protected function extractSettingsData(Request $request, array $validated, Reseller $reseller): array
    {
        $data = [];

        $trimmedStrings = [
            ResellerSettingKey::NotificationEmail->value,
            ResellerSettingKey::NotificationMobile->value,
            ResellerSettingKey::InvoicePrefix->value,
            ResellerSettingKey::InvoiceMiddlePrefix->value,
            ResellerSettingKey::InvoiceSuffix->value,
            ResellerSettingKey::InvoiceTerms->value,
            ResellerSettingKey::BankName->value,
            ResellerSettingKey::BankCardNumber->value,
            ResellerSettingKey::BankShabaNumber->value,
            ResellerSettingKey::BankAccountHolder->value,
            ResellerSettingKey::ResellerEconomicNumber->value,
            ResellerSettingKey::ResellerNationalId->value,
            ResellerSettingKey::ResellerRegistrationNumber->value,
            ResellerSettingKey::ResellerAddress->value,
            ResellerSettingKey::ResellerPostalCode->value,
        ];
        foreach ($trimmedStrings as $key) {
            if (array_key_exists($key, $validated)) {
                $data[$key] = trim((string)($validated[$key] ?? ''));
            }
        }

        if (array_key_exists(ResellerSettingKey::InvoiceTerms->value, $validated)) {
            $data[ResellerSettingKey::InvoiceFooterNote->value] = '';
        }

        if (array_key_exists(ResellerSettingKey::SubdomainPattern->value, $validated)) {
            $data[ResellerSettingKey::SubdomainPattern->value] = !empty($validated[ResellerSettingKey::SubdomainPattern->value])
                ? trim($validated[ResellerSettingKey::SubdomainPattern->value])
                : 'crm-{rand}';
        }
        if (array_key_exists(ResellerSettingKey::BrandPrimaryColor->value, $validated)) {
            $data[ResellerSettingKey::BrandPrimaryColor->value] = trim($validated[ResellerSettingKey::BrandPrimaryColor->value] ?? '#4f46e5');
        }
        foreach ([
                     ResellerSettingKey::Currency->value,
                     ResellerSettingKey::ResellerPrintMode->value,
                     ResellerSettingKey::ResellerOfficialInvoiceOrientation->value,
                     ResellerSettingKey::ResellerRoundingMode->value,
                 ] as $key) {
            if (isset($validated[$key])) {
                $data[$key] = $validated[$key];
            }
        }
        if (isset($validated[ResellerSettingKey::DefaultTaxRate->value])) {
            $data[ResellerSettingKey::DefaultTaxRate->value] = (float)$validated[ResellerSettingKey::DefaultTaxRate->value];
        }
        $data[ResellerSettingKey::TaxMode->value] = 'invoice';

        $integerKeys = [
            ResellerSettingKey::DefaultPlanDurationMonths->value,
            ResellerSettingKey::GracePeriodDays->value,
            ResellerSettingKey::NotifyDaysBeforeExpiry->value,
            ResellerSettingKey::CustomDomainYearlyPrice->value,
            ResellerSettingKey::CustomDomainMonthlyPrice->value,
            ResellerSettingKey::CustomDomainSetupFee->value,
            ResellerSettingKey::WhiteLabelYearlyPrice->value,
            ResellerSettingKey::WhiteLabelMonthlyPrice->value,
            ResellerSettingKey::WhiteLabelSetupFee->value,
            ResellerSettingKey::InvoicePadding->value,
            ResellerSettingKey::ResellerRoundingFactor->value,
        ];
        foreach ($integerKeys as $key) {
            if (isset($validated[$key])) {
                $data[$key] = (int)$validated[$key];
            }
        }

        $nullableIntKeys = [
            ResellerSettingKey::MaxAdvanceRenewalCycles->value,
            ResellerSettingKey::DefaultPackageId->value,
            ResellerSettingKey::ResellerStampStandardWidth->value,
            ResellerSettingKey::ResellerStampStandardHeight->value,
            ResellerSettingKey::ResellerStampOfficialWidth->value,
            ResellerSettingKey::ResellerStampOfficialHeight->value,
        ];
        foreach ($nullableIntKeys as $key) {
            if (array_key_exists($key, $validated)) {
                $data[$key] = (!is_null($validated[$key]) && $validated[$key] !== '')
                    ? (int)$validated[$key]
                    : null;
            }
        }

        foreach ([
                     ResellerSettingKey::AutoSuspendExpired->value,
                     ResellerSettingKey::AllowCustomDomains->value,
                 ] as $key) {
            if ($request->exists($key) || array_key_exists($key, $validated)) {
                $data[$key] = $request->boolean($key) ? 1 : 0;
            }
        }
        $data[ResellerSettingKey::EnableDefaultPackageRegistration->value] = $request->boolean(ResellerSettingKey::EnableDefaultPackageRegistration->value) ? 1 : 0;
        $data[ResellerSettingKey::InvoiceAuto->value] = $request->boolean(ResellerSettingKey::InvoiceAuto->value) ? 1 : 0;
        $data[ResellerSettingKey::ResellerUseGlobalPaymentSettings->value] = $request->boolean(ResellerSettingKey::ResellerUseGlobalPaymentSettings->value) ? 1 : 0;

        // 6. Seal / Signature file upload
        $currentSeal = ResellerSetting::get($reseller->id, ResellerSettingKey::BrandSealSignature);
        $fileUpdate = $this->handleFileUpdate($request, ResellerSettingKey::BrandSealSignature->value, $currentSeal, 'branding/stamps');
        if (!empty($fileUpdate)) {
            $data[ResellerSettingKey::BrandSealSignature->value] = $fileUpdate[ResellerSettingKey::BrandSealSignature->value];
        }

        // 7. Onboarding Tour Settings
        if (array_key_exists(ResellerSettingKey::OnboardingTourDisplayMode->value, $validated)) {
            $data[ResellerSettingKey::OnboardingTourDisplayMode->value] = $validated[ResellerSettingKey::OnboardingTourDisplayMode->value];
        }
        if (array_key_exists(ResellerSettingKey::OnboardingTourEnforcement->value, $validated)) {
            $data[ResellerSettingKey::OnboardingTourEnforcement->value] = $validated[ResellerSettingKey::OnboardingTourEnforcement->value];
        }
        if (array_key_exists(ResellerSettingKey::OnboardingTourCelebrationTitle->value, $validated)) {
            $data[ResellerSettingKey::OnboardingTourCelebrationTitle->value] = trim((string)$validated[ResellerSettingKey::OnboardingTourCelebrationTitle->value]);
        }
        if (array_key_exists(ResellerSettingKey::OnboardingTourCelebrationMessage->value, $validated)) {
            $data[ResellerSettingKey::OnboardingTourCelebrationMessage->value] = trim((string)$validated[ResellerSettingKey::OnboardingTourCelebrationMessage->value]);
        }
        if (array_key_exists(ResellerSettingKey::OnboardingTourGracePeriodDays->value, $validated)) {
            $data[ResellerSettingKey::OnboardingTourGracePeriodDays->value] = (int)$validated[ResellerSettingKey::OnboardingTourGracePeriodDays->value];
        }
        if ($request->has(ResellerSettingKey::OnboardingTourEnabled->value)) {
            $data[ResellerSettingKey::OnboardingTourEnabled->value] = $request->boolean(ResellerSettingKey::OnboardingTourEnabled->value) ? 1 : 0;
        }
        if ($request->has(ResellerSettingKey::OnboardingTourOptionalReminderEnabled->value)) {
            $data[ResellerSettingKey::OnboardingTourOptionalReminderEnabled->value] = $request->boolean(ResellerSettingKey::OnboardingTourOptionalReminderEnabled->value) ? 1 : 0;
        }
        if (array_key_exists(ResellerSettingKey::OnboardingTourOptionalReminderIntervalDays->value, $validated)) {
            $data[ResellerSettingKey::OnboardingTourOptionalReminderIntervalDays->value] = (int)$validated[ResellerSettingKey::OnboardingTourOptionalReminderIntervalDays->value];
        }
        if (array_key_exists(ResellerSettingKey::OnboardingTourOptionalReminderMode->value, $validated)) {
            $data[ResellerSettingKey::OnboardingTourOptionalReminderMode->value] = $validated[ResellerSettingKey::OnboardingTourOptionalReminderMode->value];
        }
        if (array_key_exists(ResellerSettingKey::OnboardingTourSteps->value, $validated)) {
            $stepsVal = $validated[ResellerSettingKey::OnboardingTourSteps->value];
            if (is_array($stepsVal)) {
                $rawSteps = $stepsVal;
            } else {
                $decodedSteps = json_decode((string)$stepsVal, true);
                $rawSteps = is_array($decodedSteps) ? $decodedSteps : [];
            }

            $data[ResellerSettingKey::OnboardingTourSteps->value] = $this->normalizeTourSteps($rawSteps);
        }

        // 8. Portal & Public Pricing Settings
        if ($request->has(ResellerSettingKey::PortalHeroEnabled->value)) {
            $data[ResellerSettingKey::PortalHeroEnabled->value] = $request->boolean(ResellerSettingKey::PortalHeroEnabled->value);
        }
        if (array_key_exists(ResellerSettingKey::PortalHeroBadge->value, $validated)) {
            $data[ResellerSettingKey::PortalHeroBadge->value] = trim((string)($validated[ResellerSettingKey::PortalHeroBadge->value] ?? ''));
        }
        if (array_key_exists(ResellerSettingKey::PortalHeroTitle->value, $validated)) {
            $data[ResellerSettingKey::PortalHeroTitle->value] = trim((string)($validated[ResellerSettingKey::PortalHeroTitle->value] ?? ''));
        }
        if (array_key_exists(ResellerSettingKey::PortalHeroSubtitle->value, $validated)) {
            $data[ResellerSettingKey::PortalHeroSubtitle->value] = trim((string)($validated[ResellerSettingKey::PortalHeroSubtitle->value] ?? ''));
        }
        if (array_key_exists(ResellerSettingKey::PortalHeroTrustBadges->value, $validated)) {
            $badges = $validated[ResellerSettingKey::PortalHeroTrustBadges->value];
            $data[ResellerSettingKey::PortalHeroTrustBadges->value] = is_array($badges) ? array_values(array_filter(array_map('trim', $badges))) : [];
        }
        if (array_key_exists(ResellerSettingKey::PortalDefaultPeriod->value, $validated)) {
            $data[ResellerSettingKey::PortalDefaultPeriod->value] = $validated[ResellerSettingKey::PortalDefaultPeriod->value] ?? 'monthly_price';
        }
        if (array_key_exists(ResellerSettingKey::PortalAllowedPeriods->value, $validated)) {
            $periods = $validated[ResellerSettingKey::PortalAllowedPeriods->value];
            $data[ResellerSettingKey::PortalAllowedPeriods->value] = is_array($periods) ? array_values(array_filter($periods)) : [];
        }
        if (array_key_exists(ResellerSettingKey::PortalGridColumns->value, $validated)) {
            $data[ResellerSettingKey::PortalGridColumns->value] = $validated[ResellerSettingKey::PortalGridColumns->value] ?? '3';
        }
        if (array_key_exists(ResellerSettingKey::PortalPackageSort->value, $validated)) {
            $data[ResellerSettingKey::PortalPackageSort->value] = $validated[ResellerSettingKey::PortalPackageSort->value] ?? 'features_desc';
        }
        if (array_key_exists(ResellerSettingKey::PortalFeaturedPackageId->value, $validated)) {
            $data[ResellerSettingKey::PortalFeaturedPackageId->value] = !empty($validated[ResellerSettingKey::PortalFeaturedPackageId->value])
                ? (int)$validated[ResellerSettingKey::PortalFeaturedPackageId->value]
                : null;
        }
        if ($request->has(ResellerSettingKey::PortalShowDailyPrice->value)) {
            $data[ResellerSettingKey::PortalShowDailyPrice->value] = $request->boolean(ResellerSettingKey::PortalShowDailyPrice->value);
        }
        if ($request->has(ResellerSettingKey::PortalShowSetupFee->value)) {
            $data[ResellerSettingKey::PortalShowSetupFee->value] = $request->boolean(ResellerSettingKey::PortalShowSetupFee->value);
        }
        if (array_key_exists(ResellerSettingKey::PortalCtaText->value, $validated)) {
            $data[ResellerSettingKey::PortalCtaText->value] = trim((string)($validated[ResellerSettingKey::PortalCtaText->value] ?? 'انتخاب و شروع'));
        }
        if ($request->has(ResellerSettingKey::PortalEnableFilters->value)) {
            $data[ResellerSettingKey::PortalEnableFilters->value] = $request->boolean(ResellerSettingKey::PortalEnableFilters->value);
        }
        if ($request->has(ResellerSettingKey::PortalEnableModuleFilter->value)) {
            $data[ResellerSettingKey::PortalEnableModuleFilter->value] = $request->boolean(ResellerSettingKey::PortalEnableModuleFilter->value);
        }
        if (array_key_exists(ResellerSettingKey::PortalComparisonMode->value, $validated)) {
            $data[ResellerSettingKey::PortalComparisonMode->value] = $validated[ResellerSettingKey::PortalComparisonMode->value] ?? 'collapsible';
        }
        if ($request->has(ResellerSettingKey::PortalFaqEnabled->value)) {
            $data[ResellerSettingKey::PortalFaqEnabled->value] = $request->boolean(ResellerSettingKey::PortalFaqEnabled->value);
        }
        if (array_key_exists(ResellerSettingKey::PortalFaqItems->value, $validated)) {
            $items = $validated[ResellerSettingKey::PortalFaqItems->value];
            $data[ResellerSettingKey::PortalFaqItems->value] = is_array($items) ? $items : [];
        }
        if ($request->has(ResellerSettingKey::PortalCheckoutFastTrack->value)) {
            $data[ResellerSettingKey::PortalCheckoutFastTrack->value] = $request->boolean(ResellerSettingKey::PortalCheckoutFastTrack->value);
        }

        // Pricing page "why cheaper" section
        if ($request->has(ResellerSettingKey::PortalValueEnabled->value)) {
            $data[ResellerSettingKey::PortalValueEnabled->value] = $request->boolean(ResellerSettingKey::PortalValueEnabled->value);
        }
        foreach ([
            ResellerSettingKey::PortalValueTitle,
            ResellerSettingKey::PortalValueText,
        ] as $key) {
            if (array_key_exists($key->value, $validated)) {
                $data[$key->value] = trim((string)($validated[$key->value] ?? ''));
            }
        }
        if (array_key_exists(ResellerSettingKey::PortalValueItems->value, $validated)) {
            $items = $validated[ResellerSettingKey::PortalValueItems->value];
            $data[ResellerSettingKey::PortalValueItems->value] = is_array($items) ? $items : [];
        }

        // 9. Tenant Landing (Homepage) Settings
        if ($request->has(ResellerSettingKey::LandingPrimaryColor->value)) {
            $color = trim((string) ($validated[ResellerSettingKey::LandingPrimaryColor->value] ?? ''));
            $data[ResellerSettingKey::LandingPrimaryColor->value] = $color !== '' ? $color : null;
        }
        foreach ([
            ResellerSettingKey::LandingHeroBadge,
            ResellerSettingKey::LandingHeroTitle,
            ResellerSettingKey::LandingHeroSubtitle,
            ResellerSettingKey::LandingAboutTitle,
            ResellerSettingKey::LandingAboutText,
            ResellerSettingKey::LandingContainerWidth,
            ResellerSettingKey::LandingHeroLayout,
            ResellerSettingKey::LandingHeroCtaLabel,
            ResellerSettingKey::LandingHeroLoginLabel,
            ResellerSettingKey::LandingHeroVisualTitle,
            ResellerSettingKey::LandingComparisonBeforeTitle,
            ResellerSettingKey::LandingComparisonAfterTitle,
            ResellerSettingKey::LandingCtaPrimaryLabel,
            ResellerSettingKey::LandingCtaSecondaryLabel,
            ResellerSettingKey::LandingCtaTone,
            ResellerSettingKey::LandingStickyCtaLabel,
            ResellerSettingKey::LandingMetaDescription,
            ResellerSettingKey::LandingOgTitle,
            ResellerSettingKey::LandingOgDescription,
            ResellerSettingKey::LandingContactHours,
        ] as $key) {
            if (array_key_exists($key->value, $validated)) {
                $data[$key->value] = trim((string) ($validated[$key->value] ?? ''));
            }
        }
        $landingRowShapes = [
            ResellerSettingKey::LandingHeroVisualItems->value => ['label', 'value', 'icon'],
            ResellerSettingKey::LandingComparisonRows->value => ['title', 'before', 'after'],
            ResellerSettingKey::LandingSteps->value => ['title', 'text'],
        ];
        foreach ([
            ResellerSettingKey::LandingFeatures,
            ResellerSettingKey::LandingStats,
            ResellerSettingKey::LandingFaqItems,
            ResellerSettingKey::LandingHeroVisualItems,
            ResellerSettingKey::LandingComparisonRows,
            ResellerSettingKey::LandingSteps,
        ] as $key) {
            if (!array_key_exists($key->value, $validated)) {
                continue;
            }
            $data[$key->value] = isset($landingRowShapes[$key->value])
                ? $this->normalizeLandingRows($validated[$key->value], $landingRowShapes[$key->value])
                : (is_array($validated[$key->value]) ? array_values($validated[$key->value]) : []);
        }
        if (array_key_exists(ResellerSettingKey::LandingHeroTrustBadges->value, $validated)) {
            $badges = $validated[ResellerSettingKey::LandingHeroTrustBadges->value];
            $data[ResellerSettingKey::LandingHeroTrustBadges->value] = is_array($badges)
                ? array_values(array_filter(array_map('trim', $badges), static fn ($value) => $value !== ''))
                : [];
        }
        if (array_key_exists(ResellerSettingKey::LandingSectionIntros->value, $validated)) {
            $data[ResellerSettingKey::LandingSectionIntros->value] = $this->normalizeLandingSectionIntros(
                $validated[ResellerSettingKey::LandingSectionIntros->value]
            );
        }
        foreach ([
            ResellerSettingKey::LandingShowBooking,
            ResellerSettingKey::LandingShowFeatures,
            ResellerSettingKey::LandingShowAbout,
            ResellerSettingKey::LandingShowStats,
            ResellerSettingKey::LandingShowFaq,
            ResellerSettingKey::LandingHeroVisualEnabled,
            ResellerSettingKey::LandingShowComparison,
            ResellerSettingKey::LandingShowSteps,
            ResellerSettingKey::LandingShowCta,
            ResellerSettingKey::LandingShowStickyCta,
        ] as $key) {
            if ($request->has($key->value)) {
                $data[$key->value] = $request->boolean($key->value) ? 1 : 0;
            }
        }

        return $data;
    }

    /**
     * Keep only the allowed copy fields for a repeatable landing section row.
     */
    protected function normalizeLandingRows(mixed $items, array $fields): array
    {
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $row = [];
            foreach ($fields as $field) {
                $row[$field] = trim((string) ($item[$field] ?? ''));
            }
            if (array_filter($row, static fn ($value) => $value !== '') !== []) {
                $normalized[] = $row;
            }
        }

        return array_values($normalized);
    }

    /**
     * Section intros are an associative array keyed by section slug.
     */
    protected function normalizeLandingSectionIntros(mixed $items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $section => $copy) {
            if (!is_string($section) || !is_array($copy)) {
                continue;
            }
            $normalized[$section] = [
                'eyebrow' => trim((string) ($copy['eyebrow'] ?? '')),
                'title' => trim((string) ($copy['title'] ?? '')),
                'subtitle' => trim((string) ($copy['subtitle'] ?? '')),
            ];
        }

        return $normalized;
    }

    /**
     * Normalize and validate tour steps array ensuring correct types and sort order.
     */
    protected function normalizeTourSteps(array $rawSteps): array
    {
        $normalized = [];
        $coreSteps = collect(ResellerSetting::getDefaultOnboardingSteps())->keyBy('slug');
        $index = 1;

        foreach ($rawSteps as $step) {
            if (!is_array($step)) {
                continue;
            }
            $slug = trim((string)($step['slug'] ?? ''));
            if (empty($slug)) {
                continue;
            }

            $isCore = isset($coreSteps[$slug]) || !empty($step['is_core']);
            $coreDefault = $coreSteps->get($slug, []);

            $normalized[] = [
                'slug' => $slug,
                'is_core' => $isCore,
                'enabled' => !empty($step['enabled']),
                'is_required' => $isCore ? true : !empty($step['is_required']),
                'sort_order' => isset($step['sort_order']) ? (int)$step['sort_order'] : $index,
                'title' => trim((string)($step['title'] ?? ($coreDefault['title'] ?? $slug))),
                'description' => trim((string)($step['description'] ?? ($coreDefault['description'] ?? ''))),
                'badge' => trim((string)($step['badge'] ?? ($coreDefault['badge'] ?? 'گام ' . $index))),
                'icon' => trim((string)($step['icon'] ?? ($coreDefault['icon'] ?? 'check-circle'))),
                'depends_on' => !empty($step['depends_on']) ? trim((string)$step['depends_on']) : null,
                'action_type' => trim((string)($step['action_type'] ?? ($coreDefault['action_type'] ?? 'modal'))),
                'action_target' => trim((string)($step['action_target'] ?? ($coreDefault['action_target'] ?? ''))),
                'action_url' => !empty($step['action_url']) ? trim((string)$step['action_url']) : null,
                'can_manual_complete' => !empty($step['can_manual_complete']),
            ];
            $index++;
        }

        usort($normalized, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        foreach ($normalized as $idx => &$item) {
            $item['sort_order'] = $idx + 1;
        }

        return $normalized;
    }

    /**
     * Map and normalize validated input into Reseller model branding attributes.
     */
    protected function extractBrandingData(Request $request, array $validated, Reseller $reseller): array
    {
        $data = [];

        if (!empty($validated['company_name'])) {
            $data['company_name'] = $validated['company_name'];
        }

        foreach (['brand_title', 'brand_footer_text', 'support_phone', 'support_email'] as $key) {
            if (array_key_exists($key, $validated)) {
                $data[$key] = $validated[$key];
            }
        }

        $logoUpdate = $this->handleFileUpdate($request, 'brand_logo', $reseller->brand_logo, 'branding/logos');
        if (!empty($logoUpdate)) {
            $data['brand_logo'] = $logoUpdate['brand_logo'];
        }

        $faviconUpdate = $this->handleFileUpdate($request, 'brand_favicon', $reseller->brand_favicon, 'branding/favicons');
        if (!empty($faviconUpdate)) {
            $data['brand_favicon'] = $faviconUpdate['brand_favicon'];
        }

        return $data;
    }

    /**
     * Handle upload or deletion of a branding file field.
     */
    protected function handleFileUpdate(Request $request, string $field, ?string $currentPath, string $directory): array
    {
        if ($request->boolean("remove_{$field}")) {
            $this->deleteStoredFile($currentPath);
            return [$field => null];
        }

        if ($request->hasFile($field)) {
            $this->deleteStoredFile($currentPath);
            $newPath = $this->uploadFile($request->file($field), $directory, 'public');
            return [$field => $newPath];
        }

        return [];
    }

    /**
     * Delete stored file from public disk if present.
     */
    protected function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
