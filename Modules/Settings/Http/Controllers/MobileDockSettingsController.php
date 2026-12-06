<?php

declare(strict_types=1);

namespace Modules\Settings\Http\Controllers;

use App\Services\MobileDockConfigService;
use App\Services\ThemeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class MobileDockSettingsController extends Controller
{
    public function __construct(
        private readonly MobileDockConfigService $dockConfigService,
        private readonly ThemeManager            $themeManager,
    )
    {
        $this->middleware('auth');
    }

    public function index(): View
    {
        $this->ensureAdminProActive();

        return view('settings::mobile-dock', [
            'config' => $this->dockConfigService->getConfig(),
            'icons' => $this->dockConfigService->icons(),
            'routePresets' => $this->dockConfigService->routePresets(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->ensureAdminProActive();

        $validated = $request->validate([
            'config_json' => ['required', 'string'],
        ]);

        $decoded = json_decode($validated['config_json'], true);
        if (!is_array($decoded)) {
            return back()->with('error', 'ساختار داده‌های ارسالی نامعتبر است.');
        }

        $this->dockConfigService->saveConfig($decoded);

        return redirect()
            ->route('user.settings.mobile-dock.index')
            ->with('success', 'تنظیمات داک موبایل با موفقیت ذخیره شد.');
    }

    public function reset(): RedirectResponse
    {
        $this->ensureAdminProActive();

        $this->dockConfigService->resetConfig();

        return redirect()
            ->route('user.settings.mobile-dock.index')
            ->with('success', 'تنظیمات داک موبایل به حالت پیش‌فرض بازگردانی شد.');
    }

    private function ensureAdminProActive(): void
    {
        abort_unless($this->themeManager->getActiveCrmTheme() === 'admin-pro', 404);
    }
}
