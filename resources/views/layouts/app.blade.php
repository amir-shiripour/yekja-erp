<!DOCTYPE html>
<html dir="rtl" lang="fa" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @if(function_exists('is_panel_indexing_blocked') && is_panel_indexing_blocked())
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet">
    @endif

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Scripts -->
    {{--
      Vite به صورت خودکار فایل‌های CSS و JS را بر اساس تنظیمات rtl ما بارگذاری می‌کند.
    --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Styles -->
    @livewireStyles
</head>
<body class="font-sans antialiased">
<x-banner />

<div class="min-h-screen bg-gray-100">
{{--    @livewire('navigation-menu')--}}

    <!-- Page Heading -->
    @if (isset($header))
{{--        <header class="bg-white shadow">--}}
{{--            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">--}}
                {{ $header }}
{{--            </div>--}}
{{--        </header>--}}
    @endif

    <!-- Page Content -->
    <main>
        @isset($slot)
            {{ $slot }}
        @else
            @yield('content')
        @endisset
    </main>
</div>

@stack('modals')

@livewireScripts
</body>
</html>

