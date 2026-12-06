<?php

namespace App\View\Components\ClientPortal;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Component;
use Modules\Clients\App\Services\ClientPortalConfigService;
use Nwidart\Modules\Facades\Module;

/**
 * Side menu + top bar of the client-portal theme. Used on every portal page as <x-client-portal.shell />,
 * so the menu items and their conditions live here, once.
 */
class Shell extends Component
{
    /** @var array<int, array{label: string, short: string, url: string, icon: string, current: bool, phone: bool}> */
    public array $items;

    /** Logged-in client shown at the bottom of the menu, and the color of their status dot. */
    public $client;
    public string $statusDot;
    public string $statusLabel;
    public bool $profileCurrent;

    /** Header "دسترسی سریع" dropdown (moved from the dashboard pills). */
    public array $quickLinks;
    /** Custom quick links configured in portal settings. */
    public array $customQuickLinks;
    /** Same rule as the original quick-access placeholder. */
    public bool $quickPlaceholder;

    /** Detail pages: no phone bar, the page's own sticky action bar and the back arrow are enough. */
    public bool $detail;

    /** Portal configuration flags & branding */
    public array $branding;
    public array $appearance;
    public array $announcement;
    public array $support;
    public string $portalTitle;
    public string $portalSubtitle;
    public string $portalLogoUrl;
    public bool $showStatusBadge;
    public bool $showLogout;
    public bool $allowThemeToggle;
    public bool $showQuickAccess;
    public bool $glassDockEnabled;
    public string $defaultThemeMode;

    /** @param bool $dark the page is styled for dark mode: the shell then applies the saved/system theme and shows the night-mode switch */
    public function __construct(public bool $dark = false)
    {
        $this->detail = request()->routeIs('client.appointments.show', 'client.invoices.show', 'client.orders.show', 'client.market.orders.show', 'client.payments.show');

        $portalConfig = app(ClientPortalConfigService::class);
        $this->branding = $portalConfig->branding();
        $this->appearance = $portalConfig->appearance();
        $widgets = $portalConfig->widgets();
        $access = $portalConfig->access();
        $this->announcement = $portalConfig->announcement();
        $this->support = $portalConfig->support();

        $this->portalTitle = $this->branding['title'] !== ''
            ? $this->branding['title']
            : ('پنل ' . config('clients.labels.plural', 'مشتریان'));
        $this->portalSubtitle = $this->branding['subtitle'] !== ''
            ? $this->branding['subtitle']
            : (string)config('app.name');
        $this->portalLogoUrl = (string)($this->appearance['logo_url'] ?? '');
        $this->showStatusBadge = (bool)($this->branding['show_status_badge'] ?? true);
        $this->showLogout = (bool)($access['show_logout'] ?? true);
        $this->allowThemeToggle = (bool)($this->appearance['allow_theme_toggle'] ?? true);
        $this->showQuickAccess = (bool)($widgets['quick_access'] ?? true);
        $this->glassDockEnabled = true;
        $this->defaultThemeMode = (string)($this->appearance['default_theme_mode'] ?? 'system');

        $booking = $this->isModuleActive('Booking', 'appointments') && ($widgets['appointments'] ?? true);
        $market = $this->isModuleActive('Market', 'market_orders') && ($widgets['market'] ?? true);
        $services = $this->isModuleActive('Services', 'service_invoices');
        $showOrders = $services && ($widgets['orders'] ?? true);
        $showInvoices = $services && ($widgets['invoices'] ?? true);
        $showPayments = (bool)($widgets['payments'] ?? true);

        $this->client = auth('client')->user();
        $status = optional($this->client?->status);
        $this->statusLabel = $status?->label ?? 'نامشخص';
        $this->statusDot = match ($status?->key ?? 'unknown') {
            'active' => 'bg-emerald-600',
            'pending' => 'bg-amber-500',
            'blocked', 'cancelled', 'CANCELLED' => 'bg-red-500',
            default => 'bg-gray-500',
        };
        $this->profileCurrent = request()->routeIs('client.profile.*');

        $q = fn(string $label, string $description, string $url, string $icon) => compact('label', 'description', 'url', 'icon');
        $this->quickLinks = $this->showQuickAccess
            ? array_values(array_filter([
                $q('پروفایل من', 'مشاهده و ویرایش اطلاعات حساب', route('client.profile.show'),
                    'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'),
                $booking ? $q('ثبت نوبت جدید', 'رزرو زمان برای دریافت خدمات', Route::has('booking.public.index') ? route('booking.public.index') : '#',
                    'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z') : null,
                $market ? $q('محصولات فروشگاه', 'مشاهده و خرید محصولات', Route::has('client.market.index') ? route('client.market.index') : '#',
                    'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z') : null,
                $market ? $q('دیدگاه‌ها و پرسش‌ها', 'نظرها و پرسش‌های شما درباره محصولات', route('client.market.interactions'),
                    'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z') : null,
            ]))
            : [];
        $this->customQuickLinks = $this->showQuickAccess ? ($widgets['custom_links'] ?? []) : [];
        $this->quickPlaceholder = !$booking && !$market && !$services && empty($this->customQuickLinks);

        $availableItems = [
            'dashboard' => [
                'url' => route('client.dashboard'),
                'route' => 'client.dashboard',
                'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                'active' => true,
            ],
            'appointments' => [
                'url' => route('client.appointments.index'),
                'route' => 'client.appointments.*',
                'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                'active' => $booking,
            ],
            'payments' => [
                'url' => route('client.payments.index'),
                'route' => 'client.payments.*',
                'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                'active' => $showPayments,
            ],
            'orders' => [
                'url' => route('client.orders.index'),
                'route' => 'client.orders.*',
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                'active' => $showOrders,
            ],
            'invoices' => [
                'url' => route('client.invoices.index'),
                'route' => 'client.invoices.*',
                'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                'active' => $showInvoices,
            ],
            'market' => [
                'url' => Route::has('client.market.orders.index') ? route('client.market.orders.index') : '#',
                'route' => 'client.market.orders.*',
                'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
                'active' => $market,
            ],
        ];

        $builtItems = [];
        foreach ($portalConfig->defaultNavItems() as $nav) {
            $key = $nav['key'] ?? '';
            if (empty($nav['enabled']) || !isset($availableItems[$key]) || !$availableItems[$key]['active']) {
                continue;
            }
            $meta = $availableItems[$key];
            $builtItems[] = $this->item(
                $nav['label'],
                $meta['url'],
                $meta['route'],
                $meta['icon'],
                (bool)($nav['phone'] ?? true),
                $nav['short'] ?? $nav['label']
            );
        }

        $this->items = $builtItems;
    }

    private function item(string $label, string $url, ?string $route, string $icon, bool $phone = true, ?string $short = null): array
    {
        return [
            'label' => $label,
            'short' => $short ?? $label,
            'url' => $url,
            'icon' => $icon,
            'current' => $route !== null && request()->routeIs($route),
            'phone' => $phone,
        ];
    }

    /** Same check as ClientDashboardController::isModuleActive(). */
    private function isModuleActive(string $moduleName, string $tableName): bool
    {
        return class_exists('\Nwidart\Modules\Facades\Module') &&
            Module::has($moduleName) &&
            Module::isEnabled($moduleName) &&
            Schema::hasTable($tableName);
    }

    public function render()
    {
        return view('themes.client-portal.partials.shell');
    }
}
