@php
    // Same per-tenant portal branding the classic portal layout uses
    // (ClientPortalConfigService reads tenant-scoped client settings).
    $portalData = app(\Modules\Clients\App\Services\ClientPortalConfigService::class)
        ->buildLayoutViewData(null, request());
    $portalBranding = $portalData['branding'];
    $portalAppearance = $portalData['appearance'] ?? [];
    $portalTitle = $portalBranding['title'] ?? '';
    $portalSubtitle = $portalBranding['subtitle'] ?? '';
    $portalFooterText = trim((string) ($portalBranding['footer_text'] ?? ''));
    $portalCustomCss = (string) ($portalBranding['custom_css'] ?? '');
    $defaultThemeMode = (string) ($portalAppearance['default_theme_mode'] ?? 'system');
    if (!in_array($defaultThemeMode, ['system', 'light', 'dark'], true)) {
        $defaultThemeMode = 'system';
    }
    $portalLabel = 'پنل مراجعین';

    // Same tenant primary colour / brand lockup source as the main tenant login page
    $tenantBrand = \App\Support\TenantBranding::resolve();
    $brandTitle = $tenantBrand['brandTitle'];
    $brandLogoUrl = (string) ($tenantBrand['brandLogoUrl'] ?? '');
    $brandColor = (string) ($tenantBrand['brandColor'] ?? '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" class="h-full motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $brandTitle !== '' ? 'ورود به پورتال | ' . $brandTitle : 'ورود به پورتال' }}</title>
    <link rel="icon" href="{{ $brandLogoUrl !== '' ? $brandLogoUrl : asset('favicon.ico') }}" sizes="any">

    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
    <script>
        // Stored visitor choice wins; otherwise the portal's default_theme_mode
        // applies ('system' follows prefers-color-scheme).
        try {
            const t = localStorage.getItem('theme');
            const mode = (t === 'dark' || t === 'light') ? t : @js($defaultThemeMode);
            window.LandingDefaultTheme = @js($defaultThemeMode);
            document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        } catch (e) {
        }
    </script>
    @include('themes.client-portal.partials.tokens')
    @if($brandColor !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $brandColor))
        <style>:root { --portal-brand: {{ $brandColor }}; }</style>
    @endif
    <style>
        body { font-family: 'IRANYekanX', sans-serif; background-color: var(--color-bg); }
        :root.dark body { background-color: var(--color-gray-950); }

        /* Bridge: the shared client auth form uses the indigo utility palette.
           Remap it onto the portal brand tokens so every tenant gets its own
           colour without touching the shared partial. */
        :root {
            --color-indigo-50:  var(--portal-tint);
            --color-indigo-100: var(--portal-tint);
            --color-indigo-200: color-mix(in srgb, var(--portal-primary) 22%, var(--portal-tint));
            --color-indigo-300: var(--portal-tint-ink);
            --color-indigo-400: var(--portal-tint-ink);
            --color-indigo-500: var(--portal-primary);
            --color-indigo-600: var(--portal-primary);
            --color-indigo-700: var(--portal-tint-ink);
            --color-indigo-800: var(--portal-primary-strong);
        }
        :root.dark {
            --color-indigo-50:  var(--portal-tint);
            --color-indigo-100: color-mix(in srgb, var(--portal-brand) 18%, var(--color-gray-800));
            --color-indigo-200: var(--portal-tint-ink);
            --color-indigo-300: var(--portal-tint-ink);
            --color-indigo-400: var(--portal-tint-ink);
            --color-indigo-500: var(--portal-primary);
            --color-indigo-600: var(--portal-tint-ink);
            --color-indigo-700: var(--portal-tint-ink);
            --color-indigo-800: var(--portal-tint-ink);
            --color-indigo-900: color-mix(in srgb, var(--portal-brand) 28%, var(--color-gray-800));
        }
        @if($portalCustomCss !== '')
            {!! $portalCustomCss !!}
        @endif
    </style>
</head>
<body class="min-h-screen overflow-x-hidden text-gray-900 antialiased selection:bg-(--portal-primary) selection:text-(--portal-on-primary) dark:text-gray-100">
<div class="flex min-h-screen flex-col">

    {{-- Brand lockup: same data source as the classic portal header --}}
    <header class="border-b border-gray-100/80 bg-white/85 backdrop-blur-xl dark:border-gray-800/80 dark:bg-gray-950/85">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                @if($brandLogoUrl !== '')
                    <img src="{{ $brandLogoUrl }}" alt="{{ $brandTitle }}" width="40" height="40" class="size-10 shrink-0 rounded-full object-cover shadow-(--portal-shadow)">
                @else
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)" aria-hidden="true">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $brandTitle }}</span>
                    <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400">{{ $portalSubtitle !== '' ? $portalSubtitle : 'سامانه اختصاصی' }}</span>
                </span>
            </a>
            <div class="flex items-center gap-1.5">
                @include('themes.tenant-landing.partials.back-button')
                @include('themes.tenant-landing.partials.theme-toggle')
            </div>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-md px-4 py-10 sm:py-14">
            @include('clients::portal.auth.login-body')
        </div>
    </main>

    <footer class="border-t border-gray-100 py-4 text-center text-[11px] text-gray-500 dark:border-gray-800 dark:text-gray-400">
        <p>{{ $portalFooterText !== '' ? $portalFooterText : ('کلیه حقوق متعلق به ' . $brandTitle . ' می‌باشد.') }}</p>
    </footer>
</div>
</body>
</html>
