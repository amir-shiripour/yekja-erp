@php
  $loginTenant = null;
  try {
    $tm = app(\App\Tenancy\TenantManager::class);
    $loginTenant = $tm->hasTenant() ? $tm->getTenant() : null;
  } catch (\Throwable) {
  }
  $loginBrandTitle = '';
  $loginBrandLogo = '';
  if ($loginTenant) {
    $lb = is_array($loginTenant->branding) ? $loginTenant->branding : [];
    $loginBrandTitle = trim((string) ($lb['brand_title'] ?? '')) ?: (string) ($loginTenant->name ?? '');
    $logo = trim((string) ($lb['brand_logo'] ?? ''));
    if ($logo !== '') {
      $loginBrandLogo = preg_match('#^https?://#i', $logo) ? $logo : asset('storage/' . ltrim($logo, '/'));
    }
  }
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="robots" content="noindex, nofollow" />
  <title>{{ $loginBrandTitle !== '' ? 'ورود یا ساخت حساب | ' . $loginBrandTitle : 'ورود یا ساخت حساب | یکجا' }}</title>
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
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/pages.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/auth.css') }}" />
  {{-- Reads the site's saved light/dark choice before paint --}}
  <script src="{{ asset('themes/yekja-website/js/shared-shell.js') }}"></script>
  @livewireStyles
</head>
<body class="auth-body dot-backdrop">

  <header class="auth-top container">
    <a href="{{ url('/') }}" class="brand-lockup">
      @if($loginBrandTitle !== '')
        <img src="{{ $loginBrandLogo !== '' ? $loginBrandLogo : asset('themes/yekja-website/images/icon-512x512.webp') }}" alt="{{ $loginBrandTitle }}" width="40" height="40" />
        <div class="brand-lockup-text">
          <span class="fa-name">{{ $loginBrandTitle }}</span>
          <span class="en-name">سامانه اختصاصی</span>
        </div>
      @else
        <img src="{{ asset('themes/yekja-website/images/icon-512x512.webp') }}" alt="لوگوی یکجا" width="40" height="40" />
        <div class="brand-lockup-text">
          <span class="fa-name">یکجا</span>
          <span class="en-name">YEKJA.APP</span>
        </div>
      @endif
    </a>
    <button type="button" class="icon-btn" onclick="toggleYekjaTheme()" aria-label="تغییر تم">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
    </button>
  </header>

  <main class="auth-main">
    @livewire('auth.unified-auth')
  </main>

  <p class="auth-copy">{{ $loginBrandTitle !== '' ? 'کلیه حقوق متعلق به ' . $loginBrandTitle . ' می‌باشد.' : 'کلیه حقوق متعلق به سامانه نرم‌افزاری یکجا می‌باشد.' }}</p>

  @livewireScripts
</body>
</html>
