<?php

declare(strict_types=1);

namespace App\Tenancy\PublicSite\Landing;

use App\Models\Tenant;
use App\Tenancy\PublicSite\PublicSiteContext;
use Illuminate\Support\Facades\Route;

/**
 * Always-available fallback provider: brand presence (about + contact),
 * patient portal entry when the clients module is active, and blog link when
 * the content platform has published posts.
 *
 * Items marked "fallback_only" are rendered only when no richer primary module
 * (booking) is present, so booking-driven pages keep their existing layout.
 */
class PresenceLandingProvider implements LandingProvider
{
    private const ICON_USER = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';
    private const ICON_SHIELD = 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z';
    private const ICON_PHONE = 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z';
    private const ICON_CALENDAR = 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z';

    public function key(): string
    {
        return 'presence';
    }

    public function priority(): int
    {
        return 10;
    }

    public function isAvailable(Tenant $tenant, PublicSiteContext $context, array $shared): bool
    {
        return true;
    }

    public function compose(Tenant $tenant, PublicSiteContext $context, array $shared): array
    {
        $brandTitle = $shared['brand']['title'];
        $supportPhone = $shared['brand']['phone'];
        $supportEmail = $shared['brand']['email'];
        $config = $shared['config'];
        $fa = $shared['fa'];
        $modules = (array) ($shared['modules'] ?? []);

        // Patient portal (clients module) — only when the module is active.
        $portalUrl = null;
        if ($this->hasModule($context, 'clients') && Route::has('client.login')) {
            $portalUrl = route('client.login');
        }

        $portalItems = [];
        if ($portalUrl) {
            if ($this->hasModule($context, 'booking')) {
                $portalItems[] = 'نوبت‌های ثبت‌شده';
            }
            if ($this->hasModule($context, 'market')) {
                $portalItems[] = 'سفارش‌های فروشگاه';
            }
            $portalItems[] = 'فاکتورها و پرداخت‌ها';
        }

        $portalSectionEnabled = (bool) ($config['landing_show_portal'] ?? true) && $portalUrl !== null;

        // Blog link only when ContentForge is active and real published posts exist.
        $blogUrl = null;
        if ($this->hasModule($context, 'contentforge') && Route::has('content.archive.default')) {
            try {
                if (class_exists(\Modules\ContentForge\App\Models\ContentPost::class)) {
                    $hasPosts = \Modules\ContentForge\App\Models\ContentPost::query()
                        ->where('tenant_id', (int) $tenant->id)
                        ->where('status', 'published')
                        ->exists();
                    if ($hasPosts) {
                        $blogUrl = route('content.archive.default');
                    }
                }
            } catch (\Throwable $e) {
                $blogUrl = null;
            }
        }

        $phoneUrl = null;
        if ($supportPhone !== '') {
            $phoneUrl = 'tel:' . preg_replace('/[^0-9+]/', '', $supportPhone);
        }

        // Primary CTA for a presence-only tenant: portal first, then phone.
        $cta = null;
        if ($portalUrl) {
            $cta = ['label' => 'ورود به پرتال', 'url' => $portalUrl, 'icon' => self::ICON_SHIELD, 'header_label' => 'پرتال مراجعین'];
        } elseif ($phoneUrl) {
            $cta = ['label' => 'تماس با ' . $brandTitle, 'url' => $phoneUrl, 'icon' => self::ICON_PHONE, 'header_label' => 'تماس'];
        }

        // Contact FAQ from real contact data.
        $faq = [];
        if ($supportPhone !== '' || $supportEmail !== '') {
            $parts = [];
            if ($supportPhone !== '') {
                $parts[] = 'شماره تماس ' . $fa($supportPhone);
            }
            if ($supportEmail !== '') {
                $parts[] = 'ایمیل ' . $supportEmail;
            }
            $faq[] = [
                'q' => 'چگونه با ' . $brandTitle . ' تماس بگیرم؟',
                'a' => 'از طریق ' . implode(' یا ', $parts) . ' می‌توانید با مجموعه در ارتباط باشید.',
            ];
        }

        $features = [];
        if ($portalUrl) {
            $features[] = [
                'icon' => 'shield',
                'title' => 'پرتال مراجعین',
                'text' => 'مشاهده نوبت‌های ثبت‌شده و پیگیری وضعیت سرویس‌ها در حساب کاربری مراجع',
                'url' => $portalUrl,
                'fallback_only' => true,
            ];
        }
        if ($blogUrl) {
            $features[] = [
                'icon' => 'calendar',
                'title' => 'مقالات و اخبار',
                'text' => 'آخرین مطالب منتشرشده ' . $brandTitle,
                'url' => $blogUrl,
                'fallback_only' => true,
            ];
        }

        $sections = [];
        if ($portalSectionEnabled) {
            $sections['portal'] = [
                'type' => 'portal',
                'id' => 'portal',
                'title' => 'پرتال مراجعین',
                'subtitle' => 'ورود به حساب کاربری برای مشاهده و پیگیری سرویس‌های ' . $brandTitle,
                'enabled' => true,
                'fallback_only' => true,
                'data' => [
                    'url' => $portalUrl,
                    'label' => 'ورود به پرتال',
                    'items' => $portalItems,
                ],
            ];
        }

        $nav = [];
        if ($portalSectionEnabled) {
            $nav[] = ['href' => '#portal', 'label' => 'پرتال مراجعین', 'icon' => self::ICON_SHIELD, 'fallback_only' => true];
        }
        if ($blogUrl) {
            $nav[] = ['href' => $blogUrl, 'label' => 'وبلاگ', 'icon' => self::ICON_CALENDAR, 'fallback_only' => true];
        }

        $aboutText = '';
        if ($supportPhone !== '' || $supportEmail !== '') {
            $parts = [];
            if ($supportPhone !== '') {
                $parts[] = 'شماره تماس ' . $fa($supportPhone);
            }
            if ($supportEmail !== '') {
                $parts[] = 'ایمیل ' . $supportEmail;
            }
            $aboutText = 'برای هماهنگی و دریافت اطلاعات بیشتر از طریق ' . implode(' یا ', $parts) . ' با ' . $brandTitle . ' در ارتباط باشید.';
        } else {
            $aboutText = 'این صفحه، صفحه رسمی ' . $brandTitle . ' است. اطلاعات و سرویس‌های مجموعه از همین صفحه در دسترس خواهد بود.';
        }

        $heroSubtitle = '';
        if ($portalUrl) {
            $heroSubtitle = 'مشاهده و پیگیری سرویس‌های ' . $brandTitle . ' از طریق پرتال مراجعین.';
        } elseif ($phoneUrl) {
            $heroSubtitle = 'برای هماهنگی و دریافت اطلاعات با ' . $brandTitle . ' تماس بگیرید.';
        }


        return [
            'tagline' => '',
            'hero' => [
                'title' => $brandTitle,
                'subtitle' => $heroSubtitle,
                'cta' => $cta,
                'visual' => null,
            ],
            'stats' => [],
            'sections' => $sections,
            'features' => $features,
            'faq' => $faq,
            'nav' => $nav,
            'work_hours' => null,
            'about_text' => $aboutText,
            'cta' => $cta,
            'cta_title' => $brandTitle,
            'sticky_label' => $portalUrl ? 'پرتال ' . $brandTitle : ($phoneUrl ? 'تماس با ' . $brandTitle : null),
            'seo' => [
                'title' => $brandTitle,
                'description' => '',
            ],
        ];
    }

    private function hasModule(PublicSiteContext $context, string $slug): bool
    {
        try {
            return $context->hasModule($slug);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
