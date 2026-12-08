<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title')</title>
  @yield('meta')
  <link rel="icon" href="{{ asset('favicon.ico') }}" />
  <style>
    @font-face {
      font-family: 'IRANYekanX';
      src: url('{{ Vite::asset('resources/fonts/iranYekanX/IRANYekanXVFaNumVF.woff2') }}') format('woff2-variations');
      font-weight: 100 900;
      font-style: normal;
      font-display: swap;
    }
  </style>
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/shared-design-system.css') }}" />
  <script src="{{ asset('themes/yekja-website/js/shared-shell.js') }}"></script>
  @stack('styles')
</head>
<body @hasSection('body_class') class="@yield('body_class')" @endif>

  @include('themes.yekja-website.header')

  @yield('content')

  @include('themes.yekja-website.footer')

  @stack('scripts')
</body>
</html>
