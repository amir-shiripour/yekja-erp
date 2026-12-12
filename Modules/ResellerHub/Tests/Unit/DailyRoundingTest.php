<?php

namespace Modules\ResellerHub\Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Helpers\ResellerHelper;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\Tests\TestCase;

/**
 * The Finance-tab rounding factor targets invoice totals. A daily equivalent
 * is much smaller, so applying the raw factor could round it down to zero and
 * hide the "daily" box on cheap packages. These tests lock down the scaled
 * behaviour used on the pricing pages.
 */
class DailyRoundingTest extends TestCase
{
    private int $resellerId = 1;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
            'session.driver' => 'array',
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        ResellerSetting::clearRuntimeCache();

        Schema::create('reseller_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('reseller_id')->primary();
            $table->string('currency', 10)->default('toman');
            $table->string('reseller_rounding_mode', 20)->default('none');
            $table->unsignedInteger('reseller_rounding_factor')->default(1000);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        ResellerSetting::clearRuntimeCache();
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    private function settings(string $mode, int $factor, string $currency = 'toman'): void
    {
        ResellerSetting::setMany($this->resellerId, [
            'currency' => $currency,
            'reseller_rounding_mode' => $mode,
            'reseller_rounding_factor' => $factor,
        ]);
    }

    public function test_nearest_rounds_daily_to_the_configured_factor(): void
    {
        $this->settings('nearest', 1000);

        $this->assertSame(17000, ResellerHelper::roundDailyPrice(16667, $this->resellerId));
    }

    public function test_factor_is_scaled_down_so_daily_never_rounds_to_zero(): void
    {
        $this->settings('nearest', 1000);

        // 333/day with a 1,000 factor would round to 0; scaled to 100 -> 300.
        $this->assertSame(300, ResellerHelper::roundDailyPrice(333, $this->resellerId));

        // 119/day scales down to 100 -> 100 (still visible, not 0).
        $this->assertSame(100, ResellerHelper::roundDailyPrice(119, $this->resellerId));

        // Even a 1/day value must stay visible.
        $this->assertSame(1, ResellerHelper::roundDailyPrice(1, $this->resellerId));
    }

    public function test_down_and_up_modes_use_the_scaled_factor(): void
    {
        $this->settings('down', 1000);
        $this->assertSame(900, ResellerHelper::roundDailyPrice(999, $this->resellerId));

        $this->settings('up', 1000);
        $this->assertSame(1000, ResellerHelper::roundDailyPrice(999, $this->resellerId));
    }

    public function test_rial_factor_is_also_scaled_for_small_daily_values(): void
    {
        $this->settings('nearest', 10000, 'rial');

        $this->assertSame(3000, ResellerHelper::roundDailyPrice(3333, $this->resellerId));
        $this->assertSame(100000, ResellerHelper::roundDailyPrice(100000, $this->resellerId));
    }

    public function test_none_mode_does_not_apply_factors(): void
    {
        $this->settings('none', 1000);

        $this->assertSame(16667, ResellerHelper::roundDailyPrice(16667, $this->resellerId));
    }

    public function test_monthly_display_price_is_rounded_too(): void
    {
        $this->settings('nearest', 1000);

        // Yearly rounded total 10,000,000 / 12 = 833,333 -> 833,000.
        $this->assertSame(833000, ResellerHelper::roundDisplayPrice(833333, $this->resellerId));

        // Cheap monthly amount still stays visible after scaling the factor.
        $this->assertSame(300, ResellerHelper::roundDisplayPrice(333, $this->resellerId));
    }
}
