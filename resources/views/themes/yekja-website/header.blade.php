<header class="site-header">
  <div class="container header-inner">
    <a href="{{ url('/') }}" class="brand-lockup">
      <img src="{{ asset('themes/yekja-website/images/icon-512x512.webp') }}" alt="لوگوی یکجا" width="40" height="40" />
      <div class="brand-lockup-text">
        <span class="fa-name">یکجا</span>
        <span class="en-name">YEKJA.APP</span>
      </div>
    </a>

    <nav class="nav-desktop" aria-label="منوی اصلی">
      <a href="{{ url('/') }}" class="nav-link" @if(request()->is('/')) style="color:var(--text-heading);font-weight:800;" @endif>صفحه اصلی</a>
      <a href="{{ url('/features') }}" class="nav-link" @if(request()->is('features')) style="color:var(--text-heading);font-weight:800;" @endif>امکانات</a>
      <a href="{{ url('/pricing') }}" class="nav-link" @if(request()->is('pricing')) style="color:var(--text-heading);font-weight:800;" @endif>تعرفه‌ها</a>
      <a href="{{ url('/contact') }}" class="nav-link" @if(request()->is('contact')) style="color:var(--text-heading);font-weight:800;" @endif>تماس با ما</a>
      <div class="nav-dropdown">
        <a href="{{ url('/about') }}" class="nav-link" @if(request()->is('about')) style="color:var(--text-heading);font-weight:800;" @endif>
          <span>ادامه</span>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
        </a>
        <div class="nav-dropdown-menu" style="min-width:220px;">
          <a href="{{ url('/about') }}" class="dropdown-item" @if(request()->is('about')) style="color:var(--text-heading);font-weight:800;" @endif>
            <div><strong>درباره ما</strong><span>داستان و ماموریت یکجا</span></div>
          </a>
          <a href="{{ url('/guide') }}" class="dropdown-item" @if(request()->is('guide')) style="color:var(--text-heading);font-weight:800;" @endif>
            <div><strong>راهنمای استفاده</strong><span>شروع سریع و آموزش بخش‌ها</span></div>
          </a>
          <a href="{{ url('/blog') }}" class="dropdown-item" @if(request()->is('blog')) style="color:var(--text-heading);font-weight:800;" @endif>
            <div><strong>وبلاگ</strong><span>مقالات رشد و مدیریت کسب‌وکار</span></div>
          </a>
          <a href="{{ url('/terms') }}" class="dropdown-item" @if(request()->is('terms')) style="color:var(--text-heading);font-weight:800;" @endif>
            <div><strong>قوانین و مقررات</strong><span>شرایط استفاده و حریم خصوصی</span></div>
          </a>
        </div>
      </div>
    </nav>

    <div class="header-actions">
      <button class="icon-btn" onclick="toggleYekjaTheme()" aria-label="تغییر تم">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
      </button>
      <a href="{{ url('/login') }}" class="btn btn-gold btn-sm">ورود | ثبت نام</a>
      <button class="icon-btn mobile-menu-btn" onclick="toggleMobileDrawer()" aria-label="منو">☰</button>
    </div>
  </div>
</header>

<div id="mobileBackdrop" class="mobile-drawer-backdrop" onclick="toggleMobileDrawer(false)"></div>
<aside id="mobileDrawer" class="mobile-drawer">
  <div>
    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:14px;border-bottom:1px solid var(--border-subtle);">
      <div class="brand-lockup">
        <img src="{{ asset('themes/yekja-website/images/icon-512x512.webp') }}" alt="یکجا" width="36" height="36" loading="lazy" decoding="async" />
        <div class="brand-lockup-text"><span class="fa-name">یکجا</span><span class="en-name">YEKJA.APP</span></div>
      </div>
      <button class="icon-btn" onclick="toggleMobileDrawer(false)">✕</button>
    </div>
    <div class="mobile-nav-list">
      <a href="{{ url('/') }}" @if(request()->is('/')) style="color:var(--text-heading);font-weight:800;" @endif>صفحه اصلی</a>
      <a href="{{ url('/features') }}" @if(request()->is('features')) style="color:var(--text-heading);font-weight:800;" @endif>امکانات</a>
      <a href="{{ url('/pricing') }}" @if(request()->is('pricing')) style="color:var(--text-heading);font-weight:800;" @endif>تعرفه‌ها</a>
      <a href="{{ url('/contact') }}" @if(request()->is('contact')) style="color:var(--text-heading);font-weight:800;" @endif>تماس با ما</a>
      <a href="{{ url('/about') }}" @if(request()->is('about')) style="color:var(--text-heading);font-weight:800;" @endif>درباره ما</a>
      <a href="{{ url('/guide') }}" @if(request()->is('guide')) style="color:var(--text-heading);font-weight:800;" @endif>راهنمای استفاده</a>
      <a href="{{ url('/blog') }}" @if(request()->is('blog')) style="color:var(--text-heading);font-weight:800;" @endif>وبلاگ</a>
      <a href="{{ url('/terms') }}" @if(request()->is('terms')) style="color:var(--text-heading);font-weight:800;" @endif>قوانین و مقررات</a>
    </div>
  </div>
  <div style="display:grid;gap:10px;padding-top:16px;">
    <button class="btn btn-ghost" onclick="toggleYekjaTheme()"><span data-theme-label>حالت شب</span></button>
    <a href="{{ url('/login') }}" class="btn btn-navy">ورود به حساب</a>
    <a href="{{ url('/') }}#signup" onclick="toggleMobileDrawer(false)" class="btn btn-gold">ساخت رایگان صفحه</a>
  </div>
</aside>
