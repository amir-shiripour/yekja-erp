<?php

namespace Modules\ResellerHub\Tests\Unit;

use Modules\ResellerHub\Tests\TestCase;

/**
 * Guards the wiring between the Finance-tab rounding settings and the public
 * pricing pages (/pricing and /user/reseller/pricing).
 *
 * The bug this locks down: prices on the pricing pages were rendered from raw
 * package amounts, ignoring reseller_rounding_mode / reseller_rounding_factor.
 */
class PricingRoundingWiringTest extends TestCase
{
    public function test_pricing_controller_passes_reseller_id_to_views(): void
    {
        $controller = file_get_contents(
            base_path('Modules/ResellerHub/App/Http/Controllers/PublicPricingController.php')
        );

        $this->assertStringContainsString('$resellerId = $reseller?->id;', $controller);
        $this->assertStringContainsString("'resellerId',", $controller);
    }

    public function test_yekja_website_pricing_view_applies_rounding(): void
    {
        $view = file_get_contents(
            base_path('resources/views/themes/yekja-website/pricing.blade.php')
        );

        $this->assertStringContainsString('$roundPrice = static fn(float|int $amount): int => ResellerHelper::roundPrice($amount, $resellerId);', $view);
        $this->assertStringContainsString('$roundPrice($pkg->getFinalPriceForMonths($months))', $view);
        $this->assertStringContainsString('$roundPrice($pkg->setup_fee)', $view);
        $this->assertStringContainsString('$roundPrice((int)$pkg->final_one_time_price)', $view);
        $this->assertStringContainsString('$roundDisplay = static fn(float|int $amount): int => ResellerHelper::roundDisplayPrice($amount, $resellerId);', $view);
        $this->assertStringContainsString('$roundDaily($finalPrice / $days)', $view);
        $this->assertStringContainsString('$roundDisplay($finalPrice / $months)', $view);
        $this->assertStringContainsString('$roundDisplay($rawPrice / $months)', $view);
    }

    public function test_resellerhub_pricing_view_applies_rounding(): void
    {
        $view = file_get_contents(
            base_path('Modules/ResellerHub/resources/views/public/pricing.blade.php')
        );

        $this->assertStringContainsString('$roundPrice = static fn(float|int $amount): int => ResellerHelper::roundPrice($amount, $resellerId);', $view);
        $this->assertStringContainsString('$roundPrice($pkg->getFinalPriceForMonths($pData[\'months\']))', $view);
        $this->assertStringContainsString('$roundPrice($pkg->setup_fee)', $view);
        $this->assertStringContainsString('$roundPrice((int)$pkg->final_one_time_price)', $view);
        $this->assertStringContainsString('$roundDaily = static fn(float|int $amount): int => ResellerHelper::roundDailyPrice($amount, $resellerId);', $view);
        $this->assertStringContainsString('$roundDaily($finalPriceForPeriod / $days)', $view);
    }

    public function test_comparison_table_rounds_prices_and_daily_rate(): void
    {
        $partial = file_get_contents(
            base_path('Modules/ResellerHub/resources/views/public/partials/pricing-comparison.blade.php')
        );

        $this->assertStringContainsString('$roundPrice($periodInfo[\'raw_price\']', $partial);
        $this->assertStringContainsString('$roundPrice($periodInfo[\'final_price\']', $partial);
        $this->assertStringContainsString('$roundDaily($finPrice / $days)', $partial);
        $this->assertStringContainsString('$roundPrice($pkg->setup_fee)', $partial);
    }
}
