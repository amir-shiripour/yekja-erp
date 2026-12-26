@php
    $tenant = $tenant ?? null;
    $homepage = $homepage ?? [];
    $landing = $landing ?? [];
    $brandTitle = $brandTitle ?? ($tenant?->name ?? config('app.name', 'سامانه'));
    $brandLogoUrl = $brandLogoUrl ?? null;
    $brandColor = $brandColor ?? null;
    $themeColor = $brandColor ?: '#0ea5e9';
    $supportPhone = $supportPhone ?? '';
    $supportEmail = $supportEmail ?? '';
    $containerClass = match ($homepage['container_width'] ?? 'standard') {
        'compact' => 'max-w-5xl',
        'wide' => 'max-w-[1440px]',
        default => 'max-w-7xl',
    };
    $brandTagline = trim((string) ($landing['tagline'] ?? '')) ?: $brandTitle;
    $navItems = is_array($landing['nav'] ?? null) ? $landing['nav'] : [];
    $headerCta = is_array($landing['header_cta'] ?? null) && !empty($landing['header_cta']['url']) ? $landing['header_cta'] : null;
    $stickyCta = is_array($landing['sticky_cta'] ?? null) ? $landing['sticky_cta'] : ['enabled' => false];
    $stickyUrl = $stickyCta['url'] ?? ($headerCta['url'] ?? null);
    $logoIcon = match ($landing['primary'] ?? '') {
        'booking' => 'calendar',
        'market' => 'shop',
        default => 'sparkles',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" class="h-full motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $themeColor }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <title>{{ trim($__env->yieldContent('title')) ?: $brandTitle }}</title>
    @yield('meta')

    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
    <script>
        try {
            const t = localStorage.getItem('theme');
            const mode = (t === 'dark' || t === 'light') ? t : 'system';
            document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        } catch (e) {
        }
    </script>
    @include('themes.client-portal.partials.tokens')
    @if($brandColor && preg_match('/^#[0-9a-fA-F]{6}$/', $brandColor))
        <style>:root { --portal-brand: {{ $brandColor }}; }</style>
    @endif
    <style>
        body {
            font-family: 'IRANYekanX', sans-serif;
            background-color: var(--color-bg);
        }

        :root.dark body {
            background-color: var(--color-gray-950);
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen overflow-x-hidden text-gray-900 antialiased selection:bg-(--portal-primary) selection:text-(--portal-on-primary) dark:text-gray-100">
<a href="#top" class="fixed start-4 top-4 z-50 -translate-y-24 rounded-full bg-(--portal-primary) px-4 py-2 text-sm font-medium text-(--portal-on-primary) opacity-0 transition-all focus:translate-y-0 focus:opacity-100">پرش به محتوا</a>
<div class="flex min-h-screen flex-col">
    <header id="site-header" class="sticky top-0 z-40 border-b border-gray-100/80 bg-white/85 backdrop-blur-xl dark:border-gray-800/80 dark:bg-gray-950/85">
        <div id="scroll-progress" class="absolute inset-x-0 bottom-0 h-0.5 bg-(--portal-primary)" aria-hidden="true"></div>
        <div class="mx-auto flex h-16 {{ $containerClass }} items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ url('/') }}" class="flex min-h-11 min-w-0 items-center gap-2.5">
                @if($brandLogoUrl)
                    <img src="{{ $brandLogoUrl }}" alt="{{ $brandTitle }}" width="36" height="36" class="size-9 shrink-0 rounded-full object-cover shadow-(--portal-shadow)">
                @else
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)" aria-hidden="true">
                        @include('themes.tenant-landing.partials.icon', ['name' => $logoIcon, 'class' => 'size-4.5'])
                    </span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $brandTitle }}</span>
                    <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $brandTagline }}</span>
                </span>
            </a>

            {{-- Compact nav: at most four key destinations (working-memory friendly). --}}
            <nav class="hidden items-center gap-1 text-sm font-medium text-gray-600 md:flex dark:text-gray-300" aria-label="منوی اصلی">
                @foreach($navItems as $item)
                    <a href="{{ $item['href'] }}" class="inline-flex min-h-11 items-center rounded-full px-3 py-2 transition-colors hover:bg-(--portal-tint) hover:text-(--portal-tint-ink) focus-visible:ring-2 focus-visible:ring-(--portal-primary)">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-2">
                {{-- Mobile nav: same destinations as the desktop nav, inside the shared dropdown. --}}
                <x-portal.dropdown placement="bottom-end" width="w-60" trigger-label="منوی ناوبری" class="md:hidden">
                    <x-slot:trigger>
                        <span class="grid size-11 place-items-center rounded-full bg-gray-100 text-gray-700 transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </span>
                    </x-slot:trigger>
                    @foreach($navItems as $item)
                        <x-portal.dropdown-item :href="$item['href']" :icon="$item['icon'] ?? null">{{ $item['label'] }}</x-portal.dropdown-item>
                    @endforeach
                </x-portal.dropdown>

                <button type="button"
                        x-data="{ mode: (window.LandingTheme?.read() ?? 'system'), on: document.documentElement.classList.contains('dark') }"
                        @click="window.LandingTheme?.cycle(); mode = window.LandingTheme.read(); on = document.documentElement.classList.contains('dark')"
                        :aria-pressed="on.toString()"
                        :aria-label="'حالت نمایش: ' + (mode === 'dark' ? 'تیره' : mode === 'light' ? 'روشن' : 'خودکار')"
                        :title="'حالت نمایش: ' + (mode === 'dark' ? 'تیره' : mode === 'light' ? 'روشن' : 'خودکار')"
                        class="grid size-11 place-items-center rounded-full bg-gray-100 text-gray-700 transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <svg x-show="mode === 'light'" x-cloak class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <svg x-show="mode === 'dark'" x-cloak class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    <svg x-show="mode === 'system'" class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </button>

                @if($headerCta)
                    <x-portal.button :href="$headerCta['url']" size="sm" class="max-sm:hidden" :icon="$headerCta['icon'] ?? null">{{ $headerCta['label'] }}</x-portal.button>
                @endif

                @include('themes.tenant-landing.partials.login-menu', ['size' => 'sm'])
            </div>
        </div>
    </header>

    <main id="top" class="flex-1 py-6 sm:py-10">
        <div class="mx-auto {{ $containerClass }} px-4 sm:px-6 lg:px-8">
            @yield('content')
        </div>
    </main>

    @yield('footer')

    @if(!empty($stickyCta['enabled']) && $stickyUrl)
        <div x-data="{ visible: false }"
             x-init="const update = () => visible = window.scrollY > 420; update(); window.addEventListener('scroll', update, { passive: true })"
             x-show="visible" x-cloak
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-6 opacity-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="translate-y-6 opacity-0"
             class="fixed inset-x-4 bottom-4 z-40 md:hidden">
            <div class="flex items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-white/95 px-4 py-3 shadow-2xl shadow-gray-900/10 backdrop-blur-xl dark:border-gray-800 dark:bg-gray-900/95 dark:shadow-black/40">
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-gray-900 dark:text-gray-100">{{ $stickyCta['label'] ?: $brandTitle }}</p>
                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ ($stickyCta['sub_label'] ?? '') !== '' ? $stickyCta['sub_label'] : $brandTagline }}</p>
                </div>
                <x-portal.button :href="$stickyUrl" size="sm">{{ ($stickyCta['button_label'] ?? '') !== '' ? $stickyCta['button_label'] : ($headerCta['label'] ?? 'اقدام') }}</x-portal.button>
            </div>
        </div>
    @endif
</div>

@stack('scripts')
</body>
</html>
