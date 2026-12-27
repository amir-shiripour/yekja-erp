<?php

namespace Modules\ResellerHub\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Modules\ResellerHub\App\Enums\QuotaKey;
use Modules\ResellerHub\App\Helpers\ResellerHelper;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerPackage;
use Modules\ResellerHub\App\Models\ResellerSetting;

class PublicPricingController extends Controller
{
    /**
     * Display public package pricing page.
     */
    public function index(): View
    {
        return view('resellerhub::public.pricing', $this->pricingData());
    }

    /**
     * Display the same pricing data inside the public website theme (/pricing).
     */
    public function website(): View
    {
        return view('themes.yekja-website.pricing', $this->pricingData());
    }

    /**
     * Shared data for both pricing pages.
     */
    private function pricingData(): array
    {
        $reseller = null;
        if (auth()->check()) {
            $user = auth()->user();
            $reseller = $user->reseller ?? Reseller::where('user_id', $user->id)->first();
        }
        if (!$reseller) {
            $reseller = Reseller::first();
        }

        $settings = $reseller ? ResellerSetting::allForReseller($reseller->id) : [];

        $validFeatureSlugs = collect(QuotaKey::cases())
            ->filter(static fn(QuotaKey $q) => $q->isFeature())
            ->map(static fn(QuotaKey $q) => $q->value)
            ->all();

        $allActive = ResellerPackage::active()->get();
        $featureAdoption = [];
        foreach ($validFeatureSlugs as $slug) {
            $featureAdoption[$slug] = $allActive->filter(static fn(ResellerPackage $p) => in_array($slug, is_array($p->features) ? $p->features : [], true))->count();
        }

        $packageSort = $settings['portal_package_sort'] ?? 'features_desc';
        if ($packageSort === 'sort_order') {
            $packages = $allActive->sortBy('sort_order')->values();
        } elseif ($packageSort === 'price_asc') {
            $packages = $allActive->sortBy(fn($p) => (int)($p->monthly_price ?: $p->yearly_price ?: 0))->values();
        } elseif ($packageSort === 'price_desc') {
            $packages = $allActive->sortByDesc(fn($p) => (int)($p->monthly_price ?: $p->yearly_price ?: 0))->values();
        } else {
            // Rank packages: Rightmost (Column 0) has most green checks (Pyramid Apex/Base)
            $packages = $allActive->sort(static function (ResellerPackage $a, ResellerPackage $b) use ($validFeatureSlugs, $featureAdoption) {
                $aFeats = count(array_intersect(is_array($a->features) ? $a->features : [], $validFeatureSlugs));
                $bFeats = count(array_intersect(is_array($b->features) ? $b->features : [], $validFeatureSlugs));

                if ($aFeats !== $bFeats) {
                    return $bFeats <=> $aFeats; // DESC: 10 checks, 7 checks, 4 checks, 2 checks...
                }

                // Tie breaker: alignment with common features stack
                $aScore = 0;
                foreach ($a->features ?? [] as $f) {
                    $aScore += ($featureAdoption[$f] ?? 0);
                }
                $bScore = 0;
                foreach ($b->features ?? [] as $f) {
                    $bScore += ($featureAdoption[$f] ?? 0);
                }

                if ($aScore !== $bScore) {
                    return $bScore <=> $aScore;
                }

                $aModules = is_array($a->modules) ? count($a->modules) : 0;
                $bModules = is_array($b->modules) ? count($b->modules) : 0;
                if ($aModules !== $bModules) {
                    return $bModules <=> $aModules;
                }

                return $b->id <=> $a->id;
            })->values();
        }

        $availablePeriods = ResellerHelper::getAllAvailablePeriods();
        $allowedPeriods = $settings['portal_allowed_periods'] ?? null;
        if (is_array($allowedPeriods) && !empty($allowedPeriods)) {
            $filteredPeriods = array_intersect_key($availablePeriods, array_flip($allowedPeriods));
            if (!empty($filteredPeriods)) {
                $availablePeriods = $filteredPeriods;
            }
        }

        $defaultPeriod = $settings['portal_default_period'] ?? 'monthly_price';
        if (!isset($availablePeriods[$defaultPeriod])) {
            $defaultPeriod = array_key_first($availablePeriods) ?? 'monthly_price';
        }

        // Never land on a period that none of the active packages offer,
        // otherwise monthly-only packages lose their buy button on first load.
        if ($packages->isNotEmpty()) {
            $periodExistsInActivePackages = $packages->contains(
                fn(ResellerPackage $p) => $p->isFree() || $p->isPeriodActive($defaultPeriod)
            );
            if (!$periodExistsInActivePackages) {
                foreach (array_keys($availablePeriods) as $periodKey) {
                    if ($packages->contains(fn(ResellerPackage $p) => $p->isFree() || $p->isPeriodActive($periodKey))) {
                        $defaultPeriod = $periodKey;
                        break;
                    }
                }
            }
        }

        $allPackages = $packages;
        $packagePeriods = [];
        foreach ($allPackages as $pkg) {
            $packagePeriods[$pkg->id] = $pkg->getPackagePeriods();
        }

        $comparisonData = $this->buildComparisonData($allPackages, $availablePeriods);

        // Reseller whose rounding settings (Finance tab) must be applied to all
        // amounts shown on the public pricing page.
        $resellerId = $reseller?->id;

        return compact(
            'packages',
            'availablePeriods',
            'defaultPeriod',
            'allPackages',
            'comparisonData',
            'packagePeriods',
            'settings',
            'resellerId',
        );
    }

    /**
     * Build the structured comparison rows grouped by category.
     * @param Collection<int, ResellerPackage> $packages
     */
    private function buildComparisonData(Collection $packages, array $availablePeriods = []): array
    {
        if ($packages->isEmpty()) {
            return [];
        }

        // Config-driven buyer-oriented priorities for modules (CRM & Finance first, then Scheduling, etc.)
        $modulePriorities = config('resellerhub.comparison_module_priorities', []);

        $allModuleSlugs = $packages
            ->flatMap(static fn(ResellerPackage $p) => is_array($p->modules) ? $p->modules : [])
            ->unique()
            ->sortBy(static fn(string $slug) => $modulePriorities[$slug] ?? 999)
            ->values();

        $allQuotaKeys = collect(QuotaKey::cases())->filter(static fn(QuotaKey $q) => $q->isNumeric());
        $allFeatureKeys = collect(QuotaKey::cases())->filter(static fn(QuotaKey $q) => $q->isFeature());
        $usedQuotaSlugs = $packages
            ->flatMap(static fn(ResellerPackage $p) => array_keys(is_array($p->limits) ? $p->limits : []))
            ->unique()->values();

        $usedFeatureSlugs = $packages
            ->flatMap(static fn(ResellerPackage $p) => is_array($p->features) ? $p->features : [])
            ->unique()->values();

        $quotaRows = $allQuotaKeys
            ->filter(static fn(QuotaKey $q) => $usedQuotaSlugs->contains($q->value))
            ->sortBy(static fn(QuotaKey $q) => $q->priority())
            ->values();

        $featureRows = $allFeatureKeys
            ->filter(static fn(QuotaKey $q) => $usedFeatureSlugs->contains($q->value))
            ->sortBy(static fn(QuotaKey $q) => $q->priority())
            ->values();

        $periodRows = collect($availablePeriods ?? ResellerHelper::getAllAvailablePeriods())
            ->map(static fn($pData, $pKey) => [
                'key' => $pKey,
                'label' => $pData['label'],
                'months' => $pData['months'] ?? ResellerPackage::resolveMonthFromPeriodKey($pKey),
            ])
            ->values()
            ->toArray();

        // 4. Build Quotas & Capabilities group rows
        $packageIds = $packages->pluck('id')->values()->all();
        $totalPackages = count($packageIds);
        $sortRowsByAdoption = static function (array &$rows) use ($packageIds, $totalPackages, $modulePriorities) {
            foreach ($rows as &$r) {
                $type = $r['type'] ?? 'module';
                $slug = $r['slug'] ?? '';
                $values = $r['values'] ?? [];

                $activeCount = 0;
                $patternScore = 0;
                foreach ($packageIds as $idx => $pkgId) {
                    $val = $values[$pkgId] ?? null;
                    $isActive = ($type === 'quota') ? ($val !== null) : ($val === true);
                    if ($isActive) {
                        $activeCount++;
                        $patternScore += (1 << ($totalPackages - 1 - $idx));
                    }
                }

                $priority = match ($type) {
                    'quota', 'feature' => QuotaKey::tryFrom($slug)?->priority() ?? 999,
                    'module' => $modulePriorities[$slug] ?? 999,
                    default => 999,
                };

                $r['active_count'] = $activeCount;
                $r['pattern_score'] = $patternScore;
                $r['priority'] = $priority;
            }
            unset($r);

            usort($rows, static function ($a, $b) {
                // 1. Number of active green icons across packages (DESC: 4 greens, 3 greens, 2 greens...)
                if ($a['active_count'] !== $b['active_count']) {
                    return $b['active_count'] <=> $a['active_count']; // DESC
                }
                if ($a['pattern_score'] !== $b['pattern_score']) {
                    return $b['pattern_score'] <=> $a['pattern_score']; // DESC
                }
                // 2. Business priority
                if ($a['priority'] !== $b['priority']) {
                    return $a['priority'] <=> $b['priority']; // ASC
                }
                return strcmp($a['label'] ?? '', $b['label'] ?? '');
            });
        };

        $quotaRowsList = [];
        if ($quotaRows->isNotEmpty()) {
            foreach ($quotaRows as $quota) {
                $values = [];
                $numericVals = [];
                foreach ($packages as $pkg) {
                    $val = $pkg->getLimit($quota);
                    $values[$pkg->id] = $val;
                    if ($val !== null && $val > 0) {
                        $numericVals[] = $val;
                    }
                }

                $maxQuota = !empty($numericVals) ? max($numericVals) : 100;
                $hasDiff = count(array_unique(array_values($values))) > 1;

                $quotaRowsList[] = [
                    'slug' => $quota->value,
                    'label' => $quota->shortTitle(),
                    'description' => trim(str_replace(['(خالی = نامحدود)', '(خالی=نامحدود)'], '', $quota->description())),
                    'type' => 'quota',
                    'unit' => $quota->unit(),
                    'max_quota' => $maxQuota,
                    'has_difference' => $hasDiff,
                    'values' => $values,
                ];
            }
            $sortRowsByAdoption($quotaRowsList);
        }

        $featureRowsList = [];
        if ($featureRows->isNotEmpty()) {
            foreach ($featureRows as $feat) {
                $values = [];
                foreach ($packages as $pkg) {
                    $values[$pkg->id] = in_array($feat->value, is_array($pkg->features) ? $pkg->features : [], true);
                }

                $hasDiff = count(array_unique(array_values($values))) > 1;

                $featureRowsList[] = [
                    'slug' => $feat->value,
                    'label' => $feat->shortTitle(),
                    'description' => $feat->description(),
                    'type' => 'feature',
                    'unit' => null,
                    'has_difference' => $hasDiff,
                    'values' => $values,
                ];
            }
            $sortRowsByAdoption($featureRowsList);
        }

        // Place green checkmark features first so the table descends like a stepped pyramid from the top
        $quotaAndFeatureRows = array_merge($featureRowsList, $quotaRowsList);

        // 5. Build Modules group rows (sorted strictly by package adoption DESC)
        $moduleRows = [];
        if ($allModuleSlugs->isNotEmpty()) {
            foreach ($allModuleSlugs as $slug) {
                $values = [];
                foreach ($packages as $pkg) {
                    $values[$pkg->id] = in_array($slug, is_array($pkg->modules) ? $pkg->modules : [], true);
                }
                $quotaEnum = QuotaKey::tryFrom($slug);
                $label = $quotaEnum?->shortTitle()
                    ?? match ($slug) {
                        'contracts' => 'قراردادها',
                        'invoices' => 'فاکتورها و صورتحساب‌ها',
                        default => ResellerHelper::getModuleTitle($slug),
                    };

                $description = $quotaEnum?->description() ?? '';
                $hasDiff = count(array_unique(array_values($values))) > 1;

                $moduleRows[] = [
                    'slug' => $slug,
                    'label' => $label,
                    'description' => $description,
                    'type' => 'module',
                    'unit' => null,
                    'has_difference' => $hasDiff,
                    'values' => $values,
                ];
            }
            $sortRowsByAdoption($moduleRows);
        }

        // 6. Group ordering: Quotas & Capabilities first (core decision drivers), then Active Modules
        $groups = [];

        if (!empty($quotaAndFeatureRows)) {
            $groups[] = [
                'category' => 'quotas_and_features',
                'label' => __('resellerhub::messages.comparison.group_quotas_and_features'),
                'rows' => $quotaAndFeatureRows,
            ];
        }

        if (!empty($moduleRows)) {
            $groups[] = [
                'category' => 'modules',
                'label' => __('resellerhub::messages.comparison.group_modules'),
                'rows' => $moduleRows,
            ];
        }

        return [
            'groups' => $groups,
            'periodRows' => $periodRows,
        ];
    }
}
