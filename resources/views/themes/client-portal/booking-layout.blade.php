@php
    $portalCfg = app(\Modules\Clients\App\Services\ClientPortalConfigService::class);
    $portalAppearance = $portalCfg->appearance();
    $portalBranding = $portalCfg->branding();
    $tenant = null;
    try {
        $tenantManager = app(\App\Tenancy\TenantManager::class);
        $tenant = $tenantManager->hasTenant() ? $tenantManager->getTenant() : null;
    } catch (\Throwable) {
    }
    $tenantBranding = is_array($tenant?->branding) ? $tenant->branding : [];
    $tenantBrandTitle = trim((string) ($tenantBranding['brand_title'] ?? ''));
    $portalTitle = $portalBranding['title'] !== ''
        ? $portalBranding['title']
        : ($tenantBrandTitle !== '' ? $tenantBrandTitle : config('app.name', 'سامانه رزرو'));
    try {
        $footerYear = \Morilog\Jalali\Jalalian::now()->format('Y');
    } catch (\Throwable) {
        $footerYear = date('Y');
    }
    $portalLogoUrl = (string) ($portalAppearance['logo_url'] ?? '');
    $defaultThemeMode = (string) ($portalAppearance['default_theme_mode'] ?? 'system');
    $allowThemeToggle = (bool) ($portalAppearance['allow_theme_toggle'] ?? true);
    $portalFooterText = trim((string) ($portalBranding['footer_text'] ?? ''));
    $portalShowFooter = (bool) ($portalAppearance['show_footer'] ?? true);
    $bookingClient = auth('client')->user();
    $headerSubtitle = trim($__env->yieldContent('header_subtitle')) ?: 'رزرو آنلاین نوبت';
    $homeUrl = trim($__env->yieldContent('home_url')) ?: route('booking.public.index');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ $portalTitle }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <script>
        try {
            const t = localStorage.getItem('theme');
            const def = @js($defaultThemeMode);
            const mode = (t === 'dark' || t === 'light') ? t : def;
            document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        } catch (e) {
        }
    </script>
    @include('themes.client-portal.partials.tokens')
    <style>
        body {
            font-family: 'IRANYekanX', sans-serif;
            background-color: var(--color-bg);
        }

        :root.dark body {
            background-color: var(--color-gray-950);
        }

        [x-cloak] {
            display: none !important;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen text-gray-900 antialiased selection:bg-(--portal-primary) selection:text-(--portal-on-primary) dark:text-gray-100">
<div class="flex min-h-screen flex-col">
    <header class="sticky top-0 z-40 border-b border-gray-100/80 bg-white/85 backdrop-blur-xl dark:border-gray-800/80 dark:bg-gray-950/85">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ $homeUrl }}" class="flex min-w-0 items-center gap-2.5">
                @if($portalLogoUrl !== '')
                    <img src="{{ $portalLogoUrl }}" alt="{{ $portalTitle }}" class="size-9 shrink-0 rounded-full object-cover shadow-(--portal-shadow)">
                @else
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)" aria-hidden="true">
                        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $portalTitle }}</span>
                    <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400">{{ $headerSubtitle }}</span>
                </span>
            </a>

            <div class="flex shrink-0 items-center gap-2">
                @if($allowThemeToggle)
                    <button type="button" x-data="{ on: document.documentElement.classList.contains('dark') }"
                            @click="on = !on; document.documentElement.classList.toggle('dark', on); try { localStorage.setItem('theme', on ? 'dark' : 'light') } catch (e) {}"
                            :aria-pressed="on.toString()" aria-label="حالت شب" title="حالت شب"
                            class="grid size-9 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow) transition-colors hover:text-gray-950 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-200 dark:hover:text-white">
                        <svg x-show="!on" class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg x-show="on" x-cloak class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </button>
                @endif

                @if($bookingClient)
                    <x-portal.button :href="route('client.dashboard')" size="sm" icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">پرتال من</x-portal.button>
                @else
                    <x-portal.button :href="route('client.login')" variant="secondary" size="sm" icon="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1">ورود به پرتال</x-portal.button>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-1 py-5 sm:py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @yield('content')
        </div>
    </main>

    @if($portalShowFooter)
        <footer class="mt-auto border-t border-gray-100 dark:border-gray-800/70">
            <div class="mx-auto max-w-5xl px-4 py-5 text-center text-xs text-gray-500 sm:px-6 dark:text-gray-400">
                {{ $portalFooterText !== '' ? $portalFooterText : '© ' . $footerYear . ' ' . $portalTitle . '. تمامی حقوق محفوظ است.' }}
            </div>
        </footer>
    @endif
</div>

<x-portal.toast />
@stack('scripts')
@livewireScripts
@livewireScriptConfig
</body>
</html>
