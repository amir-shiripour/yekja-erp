<?php

namespace Modules\Clients\App\Livewire\Settings;

use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Clients\App\Services\ClientPortalConfigService;
use Modules\Clients\Entities\Client;
use Modules\Clients\Entities\ClientSetting;
use Modules\Clients\Entities\ClientStatus;
use Modules\Clients\Entities\ClientTermsAcceptance;

#[Layout('layouts.user')]
class ClientDashboardSettings extends Component
{
    public string $activeTab = 'branding';

    // ۱) برندینگ و ظاهر پرتال
    public string $portalTitle = '';
    public string $portalSubtitle = '';
    public string $portalThemeColor = 'indigo';
    public bool $heroEnabled = true;
    public string $welcomeTitle = 'خوش آمدید، {name}';
    public string $welcomeSubtitle = '';
    public bool $showStatusBadge = true;
    public string $footerText = '';
    public string $customCss = '';
    public string $customBrandColor = '#4f46e5';
    public string $defaultThemeMode = 'system';
    public bool $allowThemeToggle = true;
    public int $portalRadius = 28;
    public bool $glassDockEnabled = true;
    public string $portalLogoUrl = '';
    public bool $showFooter = true;
    public array $portalNavItems = [];

    // ۲) ماژول‌ها، ویجت‌ها و لینک‌های دسترسی سریع
    public bool $showAppointments = true;
    public bool $showServicesOrders = true;
    public bool $showInvoices = true;
    public bool $showPayments = true;
    public bool $showMarket = true;
    public bool $showTickets = true;
    public bool $showQuickAccess = true;
    public bool $showPendingPaymentAlert = true;
    public array $customQuickLinks = [];

    // ۳) اطلاعیه سراسری و پشتیبانی شناور
    public bool $announcementEnabled = false;
    public string $announcementVariant = 'info';
    public string $announcementTitle = '';
    public string $announcementBody = '';
    public string $announcementCtaLabel = '';
    public string $announcementCtaUrl = '';
    public bool $announcementDismissible = true;

    public bool $supportEnabled = false;
    public string $supportLabel = 'پشتیبانی آنلاین';
    public string $supportPhone = '';
    public string $supportWhatsapp = '';
    public string $supportTelegram = '';
    public string $supportEmail = '';
    public string $supportHours = '';

    // ۴) دسترسی، امنیت و حالت تعمیر
    public bool $maintenanceEnabled = false;
    public string $maintenanceTitle = 'پرتال در حال بروزرسانی است';
    public string $maintenanceMessage = 'لطفاً دقایقی دیگر مجدداً تلاش کنید. از شکیبایی شما سپاسگزاریم.';
    public bool $allowProfileEdit = true;
    public bool $allowPasswordChange = true;
    public bool $showAccountLogout = true;
    public array $blockedStatusKeys = [];
    public string $blockedMessage = 'حساب کاربری شما در حال حاضر غیرفعال یا مسدود است. لطفاً با پشتیبانی تماس بگیرید.';

    // ۵) تنظیمات قوانین و مقررات (سازگار با نسخه‌های قبلی)
    public bool $termsEnabled = false;
    public string $termsTitle = 'قوانین و مقررات استفاده از پرتال';
    public string $termsContent = '';
    public string $termsVersion = '1.0';
    public string $termsBtnAccept = 'قوانین را می‌پذیرم';
    public string $termsBtnLater = 'بعداً می‌خوانم';
    public bool $termsAllowLater = true;
    public bool $termsForceScroll = true;
    public bool $termsForceAppointmentShow = false;
    public bool $termsForceBookingPaymentShow = false;
    public bool $termsForceInvoicesShow = false;
    public bool $termsForceProfileShow = false;

    public function mount(ClientPortalConfigService $portalConfig): void
    {
        $requestedTab = (string) request()->query('tab', '');
        if (in_array($requestedTab, ['branding', 'modules', 'announcement', 'access', 'terms'], true)) {
            $this->activeTab = $requestedTab;
        }

        $branding   = $portalConfig->branding();
        $appearance = $portalConfig->appearance();
        $widgets    = $portalConfig->widgets();
        $ann      = $portalConfig->announcement();
        $support  = $portalConfig->support();
        $access   = $portalConfig->access();
        $terms    = $portalConfig->terms();

        // ۱) برندینگ و ظاهر
        $this->portalTitle      = $branding['title'];
        $this->portalSubtitle   = $branding['subtitle'];
        $this->portalThemeColor = $branding['theme_color'];
        $this->heroEnabled      = $branding['hero_enabled'];
        $this->welcomeTitle     = $branding['welcome_title'];
        $this->welcomeSubtitle  = $branding['welcome_subtitle'];
        $this->showStatusBadge  = $branding['show_status_badge'];
        $this->footerText       = $branding['footer_text'];
        $this->customCss        = (string) ($portalConfig->all()['dashboard.portal.custom_css'] ?? '');
        $this->customBrandColor = $appearance['custom_brand_color'] ?: '#4f46e5';
        $this->defaultThemeMode = $appearance['default_theme_mode'];
        $this->allowThemeToggle = $appearance['allow_theme_toggle'];
        $this->portalRadius     = $appearance['radius'];
        $this->glassDockEnabled = $appearance['glass_dock_enabled'];
        $this->portalLogoUrl    = $appearance['logo_url'];
        $this->showFooter       = $appearance['show_footer'];
        $this->portalNavItems   = $portalConfig->navItems();

        // ۲) ماژول‌ها و ویجت‌ها
        $this->showAppointments        = $widgets['appointments'];
        $this->showServicesOrders      = $widgets['orders'];
        $this->showInvoices            = $widgets['invoices'];
        $this->showPayments            = $widgets['payments'];
        $this->showMarket              = $widgets['market'];
        $this->showTickets             = $widgets['tickets'];
        $this->showQuickAccess         = $widgets['quick_access'];
        $this->showPendingPaymentAlert = $widgets['pending_payment_alert'];
        $this->customQuickLinks        = $widgets['custom_links'];

        // ۳) اطلاعیه و پشتیبانی
        $this->announcementEnabled     = $ann['enabled'];
        $this->announcementVariant     = $ann['variant'];
        $this->announcementTitle       = $ann['title'];
        $this->announcementBody        = $ann['body'];
        $this->announcementCtaLabel    = $ann['cta_label'];
        $this->announcementCtaUrl      = (string) ($portalConfig->all()['dashboard.announcement.cta_url'] ?? '');
        $this->announcementDismissible = $ann['dismissible'];

        $this->supportEnabled  = $support['enabled'];
        $this->supportLabel    = $support['label'];
        $this->supportPhone    = $support['phone'];
        $this->supportWhatsapp = $support['whatsapp'];
        $this->supportTelegram = $support['telegram'];
        $this->supportEmail    = $support['email'];
        $this->supportHours    = $support['hours'];

        // ۴) دسترسی و امنیت
        $this->maintenanceEnabled  = $access['maintenance_enabled'];
        $this->maintenanceTitle    = $access['maintenance_title'];
        $this->maintenanceMessage  = $access['maintenance_message'];
        $this->allowProfileEdit    = $access['allow_profile_edit'];
        $this->allowPasswordChange = $access['allow_password_change'];
        $this->showAccountLogout   = $access['show_logout'];
        $this->blockedStatusKeys   = $access['blocked_status_keys'];
        $this->blockedMessage      = $access['blocked_message'];

        // ۵) قوانین و مقررات
        $this->termsEnabled                 = $terms['enabled'];
        $this->termsTitle                   = $terms['title'];
        $this->termsContent                 = $terms['content'];
        $this->termsVersion                 = $terms['version'];
        $this->termsBtnAccept               = $terms['btn_accept'];
        $this->termsBtnLater                = $terms['btn_later'];
        $this->termsAllowLater              = $terms['allow_later'];
        $this->termsForceScroll             = $terms['force_scroll'];
        $this->termsForceAppointmentShow    = $terms['force_appointment_show'];
        $this->termsForceBookingPaymentShow = $terms['force_booking_payment_show'];
        $this->termsForceInvoicesShow       = $terms['force_invoices_show'];
        $this->termsForceProfileShow        = $terms['force_profile_show'];
    }

    public function saveBranding(): void
    {
        $this->validate([
            'portalTitle'      => ['nullable', 'string', 'max:150'],
            'portalSubtitle'   => ['nullable', 'string', 'max:200'],
            'portalThemeColor' => ['required', 'in:charcoal,indigo,emerald,blue,violet,rose,amber,slate,custom'],
            'customBrandColor' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'defaultThemeMode' => ['required', 'in:system,light,dark'],
            'portalRadius'     => ['required', 'integer', 'in:20,28,36'],
            'portalLogoUrl'    => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/(?!\/))/i'],
            'welcomeTitle'     => ['nullable', 'string', 'max:200'],
            'welcomeSubtitle'  => ['nullable', 'string', 'max:400'],
            'footerText'       => ['nullable', 'string', 'max:250'],
            'customCss'        => ['nullable', 'string', 'max:5000'],
        ]);

        $portalConfig = app(ClientPortalConfigService::class);
        $sanitizedCss = $portalConfig->sanitizeCss($this->customCss);
        $sanitizedHex = $portalConfig->sanitizeHexColor($this->customBrandColor);
        $sanitizedLogo = $portalConfig->sanitizeUrl($this->portalLogoUrl);

        $this->persistSettings([
            'dashboard.portal.title'              => trim($this->portalTitle),
            'dashboard.portal.subtitle'           => trim($this->portalSubtitle),
            'dashboard.portal.theme_color'        => $this->portalThemeColor,
            'dashboard.portal.custom_brand_color' => $sanitizedHex,
            'dashboard.portal.default_theme_mode' => $this->defaultThemeMode,
            'dashboard.portal.allow_theme_toggle' => $this->allowThemeToggle,
            'dashboard.portal.radius'             => $this->portalRadius,
            'dashboard.portal.glass_dock_enabled' => true,
            'dashboard.portal.logo_url'           => $sanitizedLogo,
            'dashboard.portal.show_footer'        => $this->showFooter,
            'dashboard.portal.hero_enabled'       => $this->heroEnabled,
            'dashboard.portal.welcome_title'      => trim($this->welcomeTitle) ?: 'خوش آمدید، {name}',
            'dashboard.portal.welcome_subtitle'   => trim($this->welcomeSubtitle),
            'dashboard.portal.show_status_badge'  => $this->showStatusBadge,
            'dashboard.portal.footer_text'        => trim($this->footerText),
            'dashboard.portal.custom_css'         => $sanitizedCss,
        ], 'تنظیمات برندینگ و ظاهر پرتال با موفقیت ذخیره شد.', 'تنظیمات برندینگ و ظاهر پرتال ذخیره شد.');
    }

    public function addCustomLink(): void
    {
        if (count($this->customQuickLinks) >= 6) {
            $this->dispatch('toast', type: 'warning', title: 'محدودیت لینک', message: 'حداکثر ۶ لینک سفارشی می‌توانید اضافه کنید.');

            return;
        }

        $this->customQuickLinks[] = [
            'title'   => '',
            'url'     => '',
            'new_tab' => true,
        ];
    }

    public function removeCustomLink(int $index): void
    {
        if (isset($this->customQuickLinks[$index])) {
            unset($this->customQuickLinks[$index]);
            $this->customQuickLinks = array_values($this->customQuickLinks);
        }
    }

    public function moveNavItem(int $index, int $delta): void
    {
        $target = $index + $delta;
        if (!isset($this->portalNavItems[$index]) || !isset($this->portalNavItems[$target])) {
            return;
        }
        $items = $this->portalNavItems;
        [$moved] = array_splice($items, $index, 1);
        array_splice($items, $target, 0, [$moved]);
        $this->portalNavItems = array_values($items);
    }

    public function resetNavItems(): void
    {
        $this->portalNavItems = app(ClientPortalConfigService::class)->defaultNavItems();
        $this->dispatch('toast', type: 'info', title: 'بازنشانی منو', message: 'آیتم‌های منوی پرتال به حالت پیش‌فرض بازگشتند. برای ثبت نهایی ذخیره کنید.');
    }

    public function saveModules(): void
    {
        $this->validate([
            'customQuickLinks'           => ['array', 'max:6'],
            'customQuickLinks.*.title'   => ['required_with:customQuickLinks.*.url', 'string', 'max:80'],
            'customQuickLinks.*.url'     => ['required_with:customQuickLinks.*.title', 'nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/(?!\/))/i'],
            'customQuickLinks.*.new_tab' => ['boolean'],
        ]);

        $portalConfig = app(ClientPortalConfigService::class);
        $sanitizedLinks = collect($this->customQuickLinks)
            ->map(fn ($item) => [
                'title'   => trim((string) ($item['title'] ?? '')),
                'url'     => $portalConfig->sanitizeUrl((string) ($item['url'] ?? '')),
                'new_tab' => !empty($item['new_tab']),
            ])
            ->filter(fn ($item) => $item['title'] !== '' && $item['url'] !== '')
            ->values()
            ->all();

        $this->customQuickLinks = $sanitizedLinks;

        $this->persistSettings([
            'dashboard.widgets.appointments'          => $this->showAppointments,
            'dashboard.widgets.orders'                => $this->showServicesOrders,
            'dashboard.widgets.invoices'              => $this->showInvoices,
            'dashboard.widgets.payments'              => $this->showPayments,
            'dashboard.widgets.market'                => $this->showMarket,
            'dashboard.widgets.tickets'               => $this->showTickets,
            'dashboard.widgets.quick_access'          => $this->showQuickAccess,
            'dashboard.widgets.pending_payment_alert' => $this->showPendingPaymentAlert,
            'dashboard.portal.custom_links'           => json_encode($sanitizedLinks, JSON_UNESCAPED_UNICODE),
        ], 'تنظیمات ماژول‌ها و لینک‌های سریع ذخیره شد.', 'تنظیمات ماژول‌ها و لینک‌های سریع پرتال ذخیره شد.');
    }

    public function saveAnnouncement(): void
    {
        $this->validate([
            'announcementVariant'  => ['required', 'in:info,success,warning,danger'],
            'announcementTitle'    => ['nullable', 'string', 'max:180'],
            'announcementBody'     => ['nullable', 'string', 'max:1000'],
            'announcementCtaLabel' => ['nullable', 'string', 'max:80'],
            'announcementCtaUrl'   => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/(?!\/))/i'],
            'supportLabel'         => ['nullable', 'string', 'max:80'],
            'supportPhone'         => ['nullable', 'string', 'max:40'],
            'supportWhatsapp'      => ['nullable', 'string', 'max:120'],
            'supportTelegram'      => ['nullable', 'string', 'max:120'],
            'supportEmail'         => ['nullable', 'email', 'max:150'],
            'supportHours'         => ['nullable', 'string', 'max:120'],
        ]);

        $ctaUrl = app(ClientPortalConfigService::class)->sanitizeUrl($this->announcementCtaUrl);

        $this->persistSettings([
            'dashboard.announcement.enabled'     => $this->announcementEnabled,
            'dashboard.announcement.variant'     => $this->announcementVariant,
            'dashboard.announcement.title'       => trim($this->announcementTitle),
            'dashboard.announcement.body'        => trim($this->announcementBody),
            'dashboard.announcement.cta_label'   => trim($this->announcementCtaLabel),
            'dashboard.announcement.cta_url'     => $ctaUrl,
            'dashboard.announcement.dismissible' => $this->announcementDismissible,
            'dashboard.support.enabled'          => $this->supportEnabled,
            'dashboard.support.label'            => trim($this->supportLabel) ?: 'پشتیبانی آنلاین',
            'dashboard.support.phone'            => trim($this->supportPhone),
            'dashboard.support.whatsapp'         => trim($this->supportWhatsapp),
            'dashboard.support.telegram'         => trim($this->supportTelegram),
            'dashboard.support.email'            => trim($this->supportEmail),
            'dashboard.support.hours'            => trim($this->supportHours),
        ], 'تنظیمات اطلاعیه سراسری و پشتیبانی پرتال ذخیره شد.', 'تنظیمات اطلاعیه و پشتیبانی با موفقیت ذخیره شد.');
    }

    public function saveAccess(): void
    {
        $this->validate([
            'maintenanceTitle'    => ['required', 'string', 'max:180'],
            'maintenanceMessage'  => ['required', 'string', 'max:800'],
            'blockedStatusKeys'   => ['array'],
            'blockedStatusKeys.*' => ['string', 'max:100'],
            'blockedMessage'      => ['required', 'string', 'max:800'],
        ]);

        $keys = array_values(array_unique(array_filter(array_map('strval', $this->blockedStatusKeys))));
        $this->blockedStatusKeys = $keys;

        $this->persistSettings([
            'dashboard.access.maintenance_enabled'   => $this->maintenanceEnabled,
            'dashboard.access.maintenance_title'     => trim($this->maintenanceTitle),
            'dashboard.access.maintenance_message'   => trim($this->maintenanceMessage),
            'dashboard.access.allow_profile_edit'    => $this->allowProfileEdit,
            'dashboard.access.allow_password_change' => $this->allowPasswordChange,
            'dashboard.access.show_logout'           => $this->showAccountLogout,
            'dashboard.access.blocked_status_keys'   => json_encode($keys, JSON_UNESCAPED_UNICODE),
            'dashboard.access.blocked_message'       => trim($this->blockedMessage),
        ], 'تنظیمات دسترسی، امنیت و حالت تعمیر پرتال ذخیره شد.', 'تنظیمات دسترسی و امنیت پرتال ذخیره شد.');
    }

    public function bumpTermsVersion(): void
    {
        $ver = trim($this->termsVersion);
        if (preg_match('/^(\d+)(?:\.(\d+))?$/', $ver, $m)) {
            $major = (int) $m[1];
            $minor = isset($m[2]) ? ((int) $m[2]) + 1 : 1;
            $this->termsVersion = "{$major}.{$minor}";
        } else {
            $this->termsVersion = '1.1';
        }
    }

    public function saveTerms(): void
    {
        $this->validate([
            'termsTitle'     => ['required', 'string', 'max:255'],
            'termsVersion'   => ['required', 'string', 'max:50'],
            'termsBtnAccept' => ['required', 'string', 'max:100'],
            'termsBtnLater'  => ['required', 'string', 'max:100'],
        ]);

        $this->persistSettings([
            'dashboard.terms.enabled'                    => $this->termsEnabled,
            'dashboard.terms.title'                      => $this->termsTitle,
            'dashboard.terms.content'                    => $this->termsContent,
            'dashboard.terms.version'                    => trim($this->termsVersion),
            'dashboard.terms.btn_accept'                 => $this->termsBtnAccept,
            'dashboard.terms.btn_later'                  => $this->termsBtnLater,
            'dashboard.terms.allow_later'                => $this->termsAllowLater,
            'dashboard.terms.force_scroll'               => $this->termsForceScroll,
            'dashboard.terms.force_appointment_show'     => $this->termsForceAppointmentShow,
            'dashboard.terms.force_booking_payment_show' => $this->termsForceBookingPaymentShow,
            'dashboard.terms.force_invoices_show'        => $this->termsForceInvoicesShow,
            'dashboard.terms.force_profile_show'         => $this->termsForceProfileShow,
        ], 'تنظیمات قوانین و مقررات داشبورد کلاینت با موفقیت ذخیره شد.', 'تنظیمات قوانین و مقررات با موفقیت ذخیره شد.');
    }

    /**
     * Persist setting batch atomically and clear per-request memoization.
     *
     * @param  array<string, mixed>  $values
     */
    private function persistSettings(array $values, string $flashMessage, string $toastMessage): void
    {
        ClientSetting::setMany($values);
        app(ClientPortalConfigService::class)->clearMemo();

        session()->flash('success', $flashMessage);
        $this->dispatch('toast', type: 'success', title: 'ذخیره تنظیمات', message: $toastMessage);
    }

    public function render()
    {
        $statusOptions = [];
        $termsStats = [
            'totalClients'      => 0,
            'acceptedCount'     => 0,
            'acceptancePercent' => 0,
        ];

        try {
            if (Schema::hasTable('client_statuses')) {
                $statusOptions = ClientStatus::query()
                    ->orderBy('sort_order')
                    ->get(['key', 'label'])
                    ->map(fn ($st) => [
                        'value' => (string) $st->key,
                        'label' => (string) $st->label,
                    ])
                    ->values()
                    ->all();
            }

            if (Schema::hasTable('clients')) {
                $total = Client::query()->count();
                $accepted = 0;
                if (Schema::hasTable('client_terms_acceptances')) {
                    $accepted = ClientTermsAcceptance::query()
                        ->where('version', trim($this->termsVersion))
                        ->distinct('client_id')
                        ->count('client_id');
                }
                $termsStats = [
                    'totalClients'      => $total,
                    'acceptedCount'     => $accepted,
                    'acceptancePercent' => $total > 0 ? (int) min(100, round(($accepted / $total) * 100)) : 0,
                ];
            }
        } catch (\Throwable) {
        }

        return view('clients::user.settings.dashboard', [
            'statusOptions' => $statusOptions,
            'termsStats'    => $termsStats,
        ]);
    }
}
