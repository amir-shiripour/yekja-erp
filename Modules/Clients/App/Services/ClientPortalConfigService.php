<?php

declare(strict_types=1);

namespace Modules\Clients\App\Services;

use Illuminate\Http\Request;
use Modules\Clients\Entities\Client;
use Modules\Clients\Entities\ClientSetting;

class ClientPortalConfigService
{
    /**
     * Per-request memoized raw key/value settings map.
     *
     * @var array<string, mixed>|null
     */
    private ?array $memo = null;

    public const DEFAULTS = [
        // Branding & Hero
        'dashboard.portal.title' => '',
        'dashboard.portal.subtitle' => '',
        'dashboard.portal.theme_color' => 'indigo',
        'dashboard.portal.hero_enabled' => true,
        'dashboard.portal.welcome_title' => 'خوش آمدید، {name}',
        'dashboard.portal.welcome_subtitle' => '',
        'dashboard.portal.show_status_badge' => true,
        'dashboard.portal.footer_text' => '',
        'dashboard.portal.custom_css' => '',
        'dashboard.portal.custom_brand_color' => '',
        'dashboard.portal.default_theme_mode' => 'system',
        'dashboard.portal.allow_theme_toggle' => true,
        'dashboard.portal.radius' => 28,
        'dashboard.portal.glass_dock_enabled' => true,
        'dashboard.portal.logo_url' => '',
        'dashboard.portal.show_footer' => true,
        'dashboard.portal.nav_items' => '[]',

        // Modules & Quick Links
        'dashboard.widgets.appointments' => true,
        'dashboard.widgets.orders' => true,
        'dashboard.widgets.invoices' => true,
        'dashboard.widgets.payments' => true,
        'dashboard.widgets.market' => true,
        'dashboard.widgets.tickets' => true,
        'dashboard.widgets.quick_access' => true,
        'dashboard.widgets.pending_payment_alert' => true,
        'dashboard.portal.custom_links' => '[]',

        // Announcement
        'dashboard.announcement.enabled' => false,
        'dashboard.announcement.variant' => 'info',
        'dashboard.announcement.title' => '',
        'dashboard.announcement.body' => '',
        'dashboard.announcement.cta_label' => '',
        'dashboard.announcement.cta_url' => '',
        'dashboard.announcement.dismissible' => true,

        // Support
        'dashboard.support.enabled' => false,
        'dashboard.support.label' => 'پشتیبانی آنلاین',
        'dashboard.support.phone' => '',
        'dashboard.support.whatsapp' => '',
        'dashboard.support.telegram' => '',
        'dashboard.support.email' => '',
        'dashboard.support.hours' => '',

        // Access & Maintenance
        'dashboard.access.maintenance_enabled' => false,
        'dashboard.access.maintenance_title' => 'پرتال در حال بروزرسانی است',
        'dashboard.access.maintenance_message' => 'لطفاً دقایقی دیگر مجدداً تلاش کنید. از شکیبایی شما سپاسگزاریم.',
        'dashboard.access.allow_profile_edit' => true,
        'dashboard.access.allow_password_change' => true,
        'dashboard.access.show_logout' => true,
        'dashboard.access.blocked_status_keys' => '[]',
        'dashboard.access.blocked_message' => 'حساب کاربری شما در حال حاضر غیرفعال یا مسدود است. لطفاً با پشتیبانی تماس بگیرید.',

        // Terms & Compliance
        'dashboard.terms.enabled' => false,
        'dashboard.terms.title' => 'قوانین و مقررات استفاده از پرتال',
        'dashboard.terms.content' => '',
        'dashboard.terms.version' => '1.0',
        'dashboard.terms.btn_accept' => 'قوانین را می‌پذیرم',
        'dashboard.terms.btn_later' => 'بعداً می‌خوانم',
        'dashboard.terms.allow_later' => true,
        'dashboard.terms.force_scroll' => true,
        'dashboard.terms.force_appointment_show' => false,
        'dashboard.terms.force_booking_payment_show' => false,
        'dashboard.terms.force_invoices_show' => false,
        'dashboard.terms.force_profile_show' => false,
    ];

    /**
     * Load all portal settings once per request from ClientSetting bulk cache.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->memo === null) {
            $this->memo = ClientSetting::getMany(self::DEFAULTS);
        }

        return $this->memo;
    }

    public function clearMemo(): void
    {
        $this->memo = null;
    }

    public function branding(): array
    {
        $s = $this->all();

        return [
            'title' => trim((string)$s['dashboard.portal.title']),
            'subtitle' => trim((string)$s['dashboard.portal.subtitle']),
            'theme_color' => (string)$s['dashboard.portal.theme_color'],
            'hero_enabled' => $this->toBool($s['dashboard.portal.hero_enabled']),
            'welcome_title' => (string)$s['dashboard.portal.welcome_title'],
            'welcome_subtitle' => (string)$s['dashboard.portal.welcome_subtitle'],
            'show_status_badge' => $this->toBool($s['dashboard.portal.show_status_badge']),
            'footer_text' => trim((string)$s['dashboard.portal.footer_text']),
            'custom_css' => $this->sanitizeCss((string)$s['dashboard.portal.custom_css']),
        ];
    }

    public function appearance(): array
    {
        $s = $this->all();
        $mode = (string)($s['dashboard.portal.default_theme_mode'] ?? 'system');
        if (!in_array($mode, ['system', 'light', 'dark'], true)) {
            $mode = 'system';
        }

        $radius = (int)($s['dashboard.portal.radius'] ?? 28);
        if (!in_array($radius, [20, 28, 36], true)) {
            $radius = 28;
        }

        $themeColor = (string)($s['dashboard.portal.theme_color'] ?? 'indigo');
        $customHex = $this->sanitizeHexColor((string)($s['dashboard.portal.custom_brand_color'] ?? ''));

        return [
            'theme_color'        => $themeColor,
            'custom_brand_color' => $customHex,
            'brand_css_value'    => $this->resolvePortalBrandCssValue($themeColor, $customHex),
            'default_theme_mode' => $mode,
            'allow_theme_toggle' => $this->toBool($s['dashboard.portal.allow_theme_toggle']),
            'radius'             => $radius,
            'glass_dock_enabled' => $this->toBool($s['dashboard.portal.glass_dock_enabled']),
            'logo_url'           => $this->sanitizeUrl((string)($s['dashboard.portal.logo_url'] ?? '')),
            'show_footer'        => $this->toBool($s['dashboard.portal.show_footer']),
        ];
    }

    public function resolvePortalBrandCssValue(?string $themeColor = null, ?string $customHex = null): string
    {
        $s = $this->all();
        $color = $themeColor ?? (string)($s['dashboard.portal.theme_color'] ?? 'indigo');
        $hex = $customHex ?? $this->sanitizeHexColor((string)($s['dashboard.portal.custom_brand_color'] ?? ''));

        if ($color === 'custom' && $hex !== '') {
            return $hex;
        }

        return match ($color) {
            'charcoal' => 'oklch(0.27 0.005 286)',
            'slate'    => 'oklch(0.37 0.02 260)',
            'emerald'  => 'oklch(0.55 0.16 160)',
            'blue'     => 'oklch(0.54 0.21 255)',
            'violet'   => 'oklch(0.52 0.23 295)',
            'rose'     => 'oklch(0.56 0.22 15)',
            'amber'    => 'oklch(0.62 0.18 70)',
            default    => 'oklch(0.51 0.23 264)', // indigo
        };
    }

    /**
     * @return array<int, array{key: string, label: string, short: string, phone: bool, enabled: bool}>
     */
    public function defaultNavItems(): array
    {
        return [
            ['key' => 'dashboard',    'label' => 'داشبورد',         'short' => 'داشبورد',   'phone' => true,  'enabled' => true],
            ['key' => 'appointments', 'label' => 'نوبت‌های من',     'short' => 'نوبت‌ها',   'phone' => true,  'enabled' => true],
            ['key' => 'payments',     'label' => 'صورت‌حساب‌ها',    'short' => 'پرداخت',    'phone' => true,  'enabled' => true],
            ['key' => 'orders',       'label' => 'سفارش‌های خدمات', 'short' => 'سفارش‌ها',  'phone' => true,  'enabled' => true],
            ['key' => 'invoices',     'label' => 'فاکتورها',        'short' => 'فاکتورها',  'phone' => false, 'enabled' => true],
            ['key' => 'market',       'label' => 'سفارشات فروشگاه', 'short' => 'فروشگاه',   'phone' => false, 'enabled' => true],
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, short: string, phone: bool, enabled: bool}>
     */
    public function navItems(): array
    {
        $s = $this->all();
        $raw = $s['dashboard.portal.nav_items'] ?? '[]';
        $decoded = is_array($raw) ? $raw : (json_decode((string)$raw, true) ?? []);

        $defaults = collect($this->defaultNavItems())->keyBy('key');
        if (!is_array($decoded) || empty($decoded)) {
            return $defaults->values()->all();
        }

        $result = [];
        $seen = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $key = (string)($item['key'] ?? '');
            if ($key === '' || !$defaults->has($key) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $def = $defaults->get($key);
            $label = trim((string)($item['label'] ?? ''));
            $short = trim((string)($item['short'] ?? ''));

            $result[] = [
                'key'     => $key,
                'label'   => $label !== '' ? mb_substr($label, 0, 40) : $def['label'],
                'short'   => $short !== '' ? mb_substr($short, 0, 20) : ($label !== '' ? mb_substr($label, 0, 20) : $def['short']),
                'phone'   => array_key_exists('phone', $item) ? (bool)$item['phone'] : $def['phone'],
                'enabled' => array_key_exists('enabled', $item) ? (bool)$item['enabled'] : $def['enabled'],
            ];
        }

        foreach ($defaults as $key => $def) {
            if (!isset($seen[$key])) {
                $result[] = $def;
            }
        }

        return $result;
    }

    public function sanitizeHexColor(?string $color): string
    {
        $trimmed = trim((string)$color);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $trimmed)) {
            return strtolower($trimmed);
        }

        return '';
    }

    public function widgets(): array
    {
        $s = $this->all();

        return [
            'appointments' => $this->toBool($s['dashboard.widgets.appointments']),
            'orders' => $this->toBool($s['dashboard.widgets.orders']),
            'invoices' => $this->toBool($s['dashboard.widgets.invoices']),
            'payments' => $this->toBool($s['dashboard.widgets.payments']),
            'market' => $this->toBool($s['dashboard.widgets.market']),
            'tickets' => $this->toBool($s['dashboard.widgets.tickets']),
            'quick_access' => $this->toBool($s['dashboard.widgets.quick_access']),
            'pending_payment_alert' => $this->toBool($s['dashboard.widgets.pending_payment_alert']),
            'custom_links' => $this->decodeCustomLinks($s['dashboard.portal.custom_links']),
        ];
    }

    public function announcement(): array
    {
        $s = $this->all();

        return [
            'enabled' => $this->toBool($s['dashboard.announcement.enabled']),
            'variant' => (string)$s['dashboard.announcement.variant'],
            'title' => trim((string)$s['dashboard.announcement.title']),
            'body' => trim((string)$s['dashboard.announcement.body']),
            'cta_label' => trim((string)$s['dashboard.announcement.cta_label']),
            'cta_url' => $this->sanitizeUrl((string)$s['dashboard.announcement.cta_url']),
            'dismissible' => $this->toBool($s['dashboard.announcement.dismissible']),
        ];
    }

    public function support(): array
    {
        $s = $this->all();
        $label = trim((string)$s['dashboard.support.label']);

        return [
            'enabled' => $this->toBool($s['dashboard.support.enabled']),
            'label' => $label !== '' ? $label : 'پشتیبانی آنلاین',
            'phone' => trim((string)$s['dashboard.support.phone']),
            'whatsapp' => trim((string)$s['dashboard.support.whatsapp']),
            'telegram' => trim((string)$s['dashboard.support.telegram']),
            'email' => trim((string)$s['dashboard.support.email']),
            'hours' => trim((string)$s['dashboard.support.hours']),
        ];
    }

    public function access(): array
    {
        $s = $this->all();
        $rawBlocked = $s['dashboard.access.blocked_status_keys'];
        $decoded = is_array($rawBlocked) ? $rawBlocked : (json_decode((string)$rawBlocked, true) ?? []);
        $blockedKeys = is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];

        return [
            'maintenance_enabled' => $this->toBool($s['dashboard.access.maintenance_enabled']),
            'maintenance_title' => (string)$s['dashboard.access.maintenance_title'],
            'maintenance_message' => (string)$s['dashboard.access.maintenance_message'],
            'allow_profile_edit' => $this->toBool($s['dashboard.access.allow_profile_edit']),
            'allow_password_change' => $this->toBool($s['dashboard.access.allow_password_change']),
            'show_logout' => $this->toBool($s['dashboard.access.show_logout']),
            'blocked_status_keys' => $blockedKeys,
            'blocked_message' => (string)$s['dashboard.access.blocked_message'],
        ];
    }

    public function terms(): array
    {
        $s = $this->all();

        return [
            'enabled' => $this->toBool($s['dashboard.terms.enabled']),
            'title' => (string)$s['dashboard.terms.title'],
            'content' => (string)$s['dashboard.terms.content'],
            'version' => (string)$s['dashboard.terms.version'],
            'btn_accept' => (string)$s['dashboard.terms.btn_accept'],
            'btn_later' => (string)$s['dashboard.terms.btn_later'],
            'allow_later' => $this->toBool($s['dashboard.terms.allow_later']),
            'force_scroll' => $this->toBool($s['dashboard.terms.force_scroll']),
            'force_appointment_show' => $this->toBool($s['dashboard.terms.force_appointment_show']),
            'force_booking_payment_show' => $this->toBool($s['dashboard.terms.force_booking_payment_show']),
            'force_invoices_show' => $this->toBool($s['dashboard.terms.force_invoices_show']),
            'force_profile_show' => $this->toBool($s['dashboard.terms.force_profile_show']),
        ];
    }

    public function themeGradients(string $color): array
    {
        return match ($color) {
            'emerald' => [
                'logo' => 'from-emerald-500 to-teal-600 shadow-emerald-500/20',
                'hero' => 'from-emerald-600 to-teal-700 shadow-emerald-600/20',
            ],
            'blue' => [
                'logo' => 'from-blue-500 to-indigo-600 shadow-blue-500/20',
                'hero' => 'from-blue-600 to-indigo-700 shadow-blue-600/20',
            ],
            'violet' => [
                'logo' => 'from-violet-500 to-purple-600 shadow-violet-500/20',
                'hero' => 'from-violet-600 to-purple-700 shadow-violet-600/20',
            ],
            'rose' => [
                'logo' => 'from-rose-500 to-pink-600 shadow-rose-500/20',
                'hero' => 'from-rose-600 to-pink-700 shadow-rose-600/20',
            ],
            'amber' => [
                'logo' => 'from-amber-500 to-orange-600 shadow-amber-500/20',
                'hero' => 'from-amber-500 to-orange-600 shadow-amber-500/20',
            ],
            'slate' => [
                'logo' => 'from-slate-600 to-gray-800 shadow-slate-500/20',
                'hero' => 'from-slate-700 to-gray-900 shadow-slate-700/20',
            ],
            default => [
                'logo' => 'from-indigo-500 to-violet-600 shadow-indigo-500/20',
                'hero' => 'from-indigo-600 to-violet-700 shadow-indigo-600/20',
            ],
        };
    }

    public function isClientBlocked(?Client $client): bool
    {
        if (!$client) {
            return false;
        }

        $blockedKeys = $this->access()['blocked_status_keys'];
        if (empty($blockedKeys)) {
            return false;
        }

        $statusKey = $client->status?->key ?? null;

        return $statusKey !== null && in_array((string)$statusKey, $blockedKeys, true);
    }

    public function shouldShowTerms(?Client $client, Request $request): array
    {
        $terms = $this->terms();
        $access = $this->access();
        $isBlocked = $this->isClientBlocked($client);

        $isAppointmentShowPage = $request->routeIs('client.appointments.show') || $request->is('clients/appointments/*');
        $isBookingPaymentShowPage = ($request->routeIs('client.payments.show') && $request->route('type') === 'booking') || $request->is('clients/payments/booking/*');
        $isInvoicesShowPage = $request->routeIs('client.invoices.*') || $request->is('clients/invoices*');
        $isProfileShowPage = $request->routeIs('client.profile.*') || $request->is('clients/profile*');

        $isForcedPage = ($terms['force_appointment_show'] && $isAppointmentShowPage)
            || ($terms['force_booking_payment_show'] && $isBookingPaymentShowPage)
            || ($terms['force_invoices_show'] && $isInvoicesShowPage)
            || ($terms['force_profile_show'] && $isProfileShowPage);

        $showModal = !$access['maintenance_enabled']
            && !$isBlocked
            && $terms['enabled']
            && $client !== null
            && ($isForcedPage || !$client->hasAcceptedTerms($terms['version']));

        return [
            'show' => $showModal,
            'isForcedPage' => $isForcedPage,
            'terms' => $terms,
        ];
    }

    public function buildLayoutViewData(?Client $client, Request $request): array
    {
        $branding = $this->branding();
        $access = $this->access();
        $gradients = $this->themeGradients($branding['theme_color']);

        return [
            'labelPlural' => config('clients.labels.plural', 'مشتریان'),
            'branding' => $branding,
            'appearance' => $this->appearance(),
            'logoGradient' => $gradients['logo'],
            'access' => $access,
            'isBlocked' => $this->isClientBlocked($client),
            'announcement' => $this->announcement(),
            'support' => $this->support(),
            'termsGate' => $this->shouldShowTerms($client, $request),
            'clientUser' => $client,
        ];
    }

    public function sanitizeUrl(?string $url): string
    {
        $trimmed = trim((string)$url);
        if ($trimmed === '') {
            return '';
        }

        // Only allow http(s) URLs or single-leading-slash relative paths (block protocol-relative // and javascript:/data:).
        if (preg_match('/^(https?:\/\/|\/(?!\/))/i', $trimmed)) {
            return $trimmed;
        }

        return '';
    }

    public function sanitizeCss(?string $css): string
    {
        $cleaned = strip_tags((string)$css);
        $cleaned = preg_replace('/@import\b[^;]*;?/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/expression\s*\(|javascript\s*:|behavior\s*:|url\s*\(\s*["\']?\s*javascript:/i', '', $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    /**
     * @param mixed $rawLinks
     * @return array<int, array{title: string, url: string, new_tab: bool}>
     */
    private function decodeCustomLinks(mixed $rawLinks): array
    {
        $decoded = is_array($rawLinks) ? $rawLinks : (json_decode((string)$rawLinks, true) ?? []);
        if (!is_array($decoded)) {
            return [];
        }

        $links = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = trim((string)($item['title'] ?? ''));
            $url = $this->sanitizeUrl((string)($item['url'] ?? ''));
            if ($title === '' || $url === '') {
                continue;
            }
            $links[] = [
                'title' => $title,
                'url' => $url,
                'new_tab' => !empty($item['new_tab']),
            ];
        }

        return array_slice($links, 0, 6);
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int)$value === 1;
        }

        return filter_var((string)$value, FILTER_VALIDATE_BOOLEAN);
    }
}
