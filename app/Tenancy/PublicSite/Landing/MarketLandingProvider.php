<?php

declare(strict_types=1);

namespace App\Tenancy\PublicSite\Landing;

use App\Models\Tenant;
use App\Tenancy\PublicSite\PublicSiteContext;

/**
 * Landing contribution of the Market (shop) module.
 *
 * Uses the existing public shop routes (/shop) — no product queries here, so
 * an active module with an empty catalog never renders fake products.
 */
class MarketLandingProvider implements LandingProvider
{
    private const ICON_SHOP = 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z';

    public function key(): string
    {
        return 'market';
    }

    public function priority(): int
    {
        return 80;
    }

    public function isAvailable(Tenant $tenant, PublicSiteContext $context, array $shared): bool
    {
        try {
            $section = $context->marketSection();

            return !empty($section['enabled']) && !empty($section['url']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function compose(Tenant $tenant, PublicSiteContext $context, array $shared): array
    {
        $brandTitle = $shared['brand']['title'];
        $config = $shared['config'];
        $section = $context->marketSection();
        $shopUrl = (string) ($section['url'] ?? '');

        $sectionEnabled = (bool) ($config['landing_show_market'] ?? true);

        return [
            'tagline' => 'فروشگاه آنلاین',
            'hero' => [
                'title' => 'فروشگاه ' . $brandTitle,
                'subtitle' => 'مشاهده محصولات و خرید آنلاین از ' . $brandTitle . '.',
                'cta' => [
                    'label' => 'مشاهده فروشگاه',
                    'url' => $shopUrl,
                    'icon' => self::ICON_SHOP,
                    'header_label' => 'فروشگاه',
                ],
                'visual' => null,
            ],
            'stats' => [],
            'sections' => [
                'market' => [
                    'type' => 'market',
                    'id' => 'market',
                    'title' => 'فروشگاه',
                    'subtitle' => 'محصولات و اقلام قابل خرید آنلاین',
                    'enabled' => $sectionEnabled,
                    'data' => [
                        'url' => $shopUrl,
                        'label' => 'مشاهده فروشگاه',
                    ],
                ],
            ],
            'features' => [[
                'icon' => 'shop',
                'title' => 'فروشگاه آنلاین',
                'text' => 'مشاهده و خرید آنلاین محصولات ' . $brandTitle,
                'url' => $shopUrl,
            ]],
            'faq' => [[
                'q' => 'چگونه از فروشگاه ' . $brandTitle . ' خرید کنم؟',
                'a' => 'فهرست محصولات و قیمت‌ها در بخش فروشگاه در دسترس است و می‌توانید سفارش خود را به‌صورت آنلاین ثبت کنید.',
            ]],
            'nav' => $sectionEnabled ? [['href' => '#market', 'label' => 'فروشگاه', 'icon' => self::ICON_SHOP]] : [],
            'work_hours' => null,
            'about_text' => null,
            'cta' => [
                'label' => 'مشاهده فروشگاه',
                'url' => $shopUrl,
                'icon' => self::ICON_SHOP,
                'header_label' => 'فروشگاه',
            ],
            'cta_title' => 'خرید آنلاین از ' . $brandTitle,
            'sticky_label' => 'فروشگاه ' . $brandTitle,
            'seo' => [
                'title' => 'فروشگاه ' . $brandTitle,
                'description' => 'مشاهده محصولات و خرید آنلاین از ' . $brandTitle . '.',
            ],
        ];
    }
}
