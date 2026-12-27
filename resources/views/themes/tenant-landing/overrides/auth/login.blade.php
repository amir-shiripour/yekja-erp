@php(extract(\App\Support\TenantBranding::resolve()))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" class="h-full motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $themeColor }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $brandTitle !== '' ? 'ورود یا ثبت‌نام | ' . $brandTitle : 'ورود | ' . config('app.name') }}</title>
    <link rel="icon" href="{{ $brandLogoUrl ?: asset('favicon.ico') }}" sizes="any">

    @vite(['resources/css/landing.css'])
    <script>
        // Applies the same persisted theme choice as the landing page before paint.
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
        body { font-family: 'IRANYekanX', sans-serif; background-color: var(--color-bg); }
        :root.dark body { background-color: var(--color-gray-950); }
    </style>
    @livewireStyles
</head>
<body class="min-h-screen overflow-x-hidden text-gray-900 antialiased selection:bg-(--portal-primary) selection:text-(--portal-on-primary) dark:text-gray-100">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-(--portal-primary) focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-(--portal-on-primary)">پرش به محتوا</a>

{{-- Brand lockup (same spot/behaviour as the landing header) --}}
<header class="border-b border-gray-100/80 bg-white/85 backdrop-blur-xl dark:border-gray-800/80 dark:bg-gray-950/85">
    <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
        <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
            @if($brandLogoUrl)
                <img src="{{ $brandLogoUrl }}" alt="{{ $brandTitle }}" width="40" height="40" class="size-10 shrink-0 rounded-full object-cover shadow-(--portal-shadow)">
            @else
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)" aria-hidden="true">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </span>
            @endif
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $brandTitle }}</span>
                <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400">سامانه اختصاصی</span>
            </span>
        </a>
        <div class="flex items-center gap-1.5">
            @include('themes.tenant-landing.partials.back-button')
            @include('themes.tenant-landing.partials.theme-toggle')
        </div>
    </div>
</header>

<main id="main" class="flex-1">
    <div class="mx-auto max-w-md px-4 py-10 sm:py-14">
        @livewire('auth.unified-auth')
    </div>
</main>

<p class="pb-8 text-center text-[11px] text-gray-500 dark:text-gray-400">
    کلیه حقوق متعلق به {{ $brandTitle }} می‌باشد.
</p>

@livewireScripts
@livewireScriptConfig
</body>
</html>
