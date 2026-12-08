@extends('themes.yekja-website.layout')

@section('title', 'نرم‌افزار نوبت‌دهی آنلاین سالن زیبایی با بیعانه امن | یکجا')

@section('meta')
  <meta name="description" content="سایت اختصاصی، لینک بیو اینستاگرام، نوبت‌دهی ۲۴ ساعته با دریافت آنلاین بیعانه امن، پیامک یادآور و باشگاه مشتریان ویژه سالن‌های زیبایی، ناخن‌کاران و آرایشگران." />
  <link rel="canonical" href="https://yekja.app/solutions/beauty-salon" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="نرم‌افزار نوبت‌دهی آنلاین سالن زیبایی با بیعانه امن | یکجا" />
  <meta property="og:description" content="طراحی ویژه سالن‌های زیبایی و لاین‌های مستقل (ناخن، مژه، رنگ مو) با لینک بیو، بیعانه شاپرک و کاهش ۷۰٪ کنسلی‌ها." />
  <meta property="og:url" content="https://yekja.app/solutions/beauty-salon" />
  <meta name="twitter:card" content="summary_large_image" />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "SoftwareApplication",
        "name": "سامانه نوبت‌دهی سالن زیبایی یکجا",
        "applicationCategory": "BusinessApplication",
        "operatingSystem": "Web",
        "url": "https://yekja.app/solutions/beauty-salon"
      },
      {
        "@type": "BreadcrumbList",
        "itemListElement": [
          { "@type": "ListItem", "position": 1, "name": "خانه", "item": "https://yekja.app/" },
          { "@type": "ListItem", "position": 2, "name": "سالن زیبایی", "item": "https://yekja.app/solutions/beauty-salon" }
        ]
      }
    ]
  }
  </script>
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
  <style>
    /* BESPOKE FEMININE / BEAUTY VERTICAL THEME (SOFT ROSE, PETAL, HEART, MINIMAL LUXURY) */
    body.beauty-theme {
      --bg-canvas: #FDF8F9;
      --bg-surface: #FFFFFF;
      --bg-subtle: #FBF0F3;
      --border-subtle: #F3DCE3;
      --border-strong: #E4BDCA;
      --text-primary: #361927;
      --text-heading: #4E1B34;
      --text-secondary: #683A50;
      --text-muted: #8C5E73;
      --action-primary-bg: #C85A7C;
      --action-primary-hover: #B04768;
      --action-primary-text: #FFFFFF;
      --action-secondary-bg: #4E1B34;
      --action-secondary-text: #FFFFFF;
      --header-bg: rgba(253, 248, 249, 0.9);
      --dot-grid: rgba(200, 90, 124, 0.12);
    }

    [data-theme="dark"] body.beauty-theme {
      --bg-canvas: #160C14;
      --bg-surface: #21121D;
      --bg-subtle: #2D1827;
      --border-subtle: #42243A;
      --border-strong: #5E3453;
      --text-primary: #FAF0F4;
      --text-heading: #FFFFFF;
      --text-secondary: #DFC3D1;
      --text-muted: #B893A5;
      --action-primary-bg: #E07A9B;
      --action-primary-hover: #EB93B0;
      --action-primary-text: #220B16;
      --header-bg: rgba(22, 12, 20, 0.9);
    }

    .beauty-hero {
      padding: 88px 0 112px;
      position: relative;
      overflow: hidden;
      border-bottom: 1px solid var(--border-subtle);
    }

    /* Minimal Delicate Floral & Heart SVG Line Art Background */
    .floral-ornament {
      position: absolute;
      pointer-events: none;
      opacity: 0.45;
      color: #D887A1;
    }

    .floral-top-left { top: 18px; left: 24px; width: 170px; }
    .floral-bottom-right { bottom: 16px; right: 20px; width: 150px; }

    .beauty-grid {
      display: grid;
      grid-template-columns: 1.08fr 0.92fr;
      gap: 44px;
      align-items: center;
      position: relative;
      z-index: 2;
    }

    @media (max-width: 900px) { .beauty-grid { grid-template-columns: 1fr; } }

    .heart-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      font-weight: 700;
      color: #B04768;
      background: var(--bg-subtle);
      border: 1px solid var(--border-subtle);
      padding: 6px 14px;
      border-radius: 999px;
    }

    [data-theme="dark"] .heart-eyebrow { color: #F2A7BE; }

    .bio-card {
      margin-top: 24px;
      background: var(--bg-surface);
      border: 1px solid var(--border-strong);
      border-radius: 22px;
      padding: 18px;
      max-width: 440px;
      box-shadow: 0 14px 34px rgba(176, 71, 104, 0.08);
    }

    .bio-link-pill {
      margin-top: 10px;
      background: linear-gradient(135deg, #4E1B34 0%, #7C2B52 100%);
      color: #FFFFFF;
      border-radius: 14px;
      padding: 12px 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 13px;
    }

    .rose-stage {
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .rose-halo {
      position: absolute;
      width: 280px;
      height: 280px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(224, 122, 155, 0.22) 0%, rgba(251, 240, 243, 0) 70%);
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      pointer-events: none;
    }

    .petal-cards {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 18px;
      margin-top: 30px;
    }

    @media (max-width: 820px) { .petal-cards { grid-template-columns: 1fr; } }

    .petal-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-subtle);
      border-radius: 24px;
      padding: 26px 22px;
    }

    .compare-beauty {
      display: grid;
      grid-template-columns: 1fr 1fr;
      border: 1px solid var(--border-subtle);
      border-radius: 26px;
      overflow: hidden;
      background: var(--bg-surface);
    }

    @media (max-width: 820px) { .compare-beauty { grid-template-columns: 1fr; } }

    .cb-col { padding: 30px; }
    .cb-col.after { background: linear-gradient(155deg, #3E1529 0%, #6A2546 100%); color: #FFFFFF; }
  </style>
@endpush

@section('body_class', 'beauty-theme')

@section('content')
  <!-- FEMININE MINIMAL HERO WITH DELICATE HEART & FLORAL LINE ART -->
  <section class="beauty-hero dot-backdrop">
    <!-- Minimal Botanical Flower SVG -->
    <svg class="floral-ornament floral-top-left" viewBox="0 0 160 160" fill="none" stroke="currentColor" stroke-width="1.3">
      <path d="M80 140 C80 100 80 75 80 45"/>
      <path d="M80 45 C65 25 45 28 48 48 C50 62 70 58 80 45Z"/>
      <path d="M80 45 C95 25 115 28 112 48 C110 62 90 58 80 45Z"/>
      <path d="M80 95 C62 82 44 90 52 104 C60 116 74 106 80 95Z"/>
      <path d="M80 82 C98 70 114 78 106 92 C98 104 86 94 80 82Z"/>
      <circle cx="80" cy="36" r="5"/>
    </svg>

    <!-- Minimal Heart Line SVG -->
    <svg class="floral-ornament floral-bottom-right" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="1.4">
      <path d="M60 98 C60 98 18 72 18 42 C18 27 30 18 43 18 C52 18 57 24 60 30 C63 24 68 18 77 18 C90 18 102 27 102 42 C102 72 60 98 60 98Z"/>
    </svg>

    <div class="container beauty-grid">
      <div>
        <div class="heart-eyebrow">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
          <span>مخصوص سالن های زیبایی، ناخن و مژه</span>
        </div>

        <h1 class="hero-h1" style="margin-top:16px;">زیبایی از شما، نظم نوبت از یکجا</h1>

        <p style="margin-top:14px;font-size:16px;color:var(--text-secondary);max-width:44ch;">
          مشتری با یک صفحه شیک و دوست داشتنی از بیو اینستاگرام ساعت خالی را می بیند، بیعانه می دهد و یک روز قبل پیامک یادآوری می گیرد.
        </p>

        <div class="bio-card">
          <div style="font-size:12px;color:var(--text-muted);">صفحه اختصاصی سالن شما در بیو اینستاگرام:</div>
          <div class="bio-link-pill">
            <span class="mono" style="color:#FBE38A;font-weight:700;">yekja.app/b/mahrokh</span>
            <span style="font-size:12px;">نوبت + نمونه کار + پرداخت</span>
          </div>
        </div>

        <div style="margin-top:24px;display:flex;flex-wrap:wrap;gap:12px;">
          <a href="{{ url('/') }}#signup" class="btn btn-gold btn-lg">ساخت رایگان صفحه سالن</a>
          <a href="{{ url('/demo-booking') }}" class="btn btn-ghost btn-lg">دیدن نمونه صفحه</a>
        </div>
      </div>

      <div class="rose-stage" data-okto-parallax>
        <div class="rose-halo"></div>
        <img src="{{ asset('themes/yekja-website/images/okto-beauty-salon.webp') }}" alt="اوکتو در سالن زیبایی" class="okto-cutout okto-float" data-parallax-target style="width:270px;position:relative;z-index:2;" width="610" height="680" fetchpriority="high" decoding="async" />
        <div class="okto-floor-shadow" style="width:145px;margin-top:6px;"></div>
      </div>
    </div>
  </section>

  <!-- 3 FEMININE FEATURE CARDS -->
  <section class="section-pad">
    <div class="container">
      <h2 class="section-h2">همه ابزارهای یک سالن مرتب</h2>
      <div class="petal-cards">
        <div class="petal-card">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#C85A7C" stroke-width="1.8" style="margin-bottom:12px;"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
          <h3 class="title-md">گالری نمونه کار و نوبت دهی</h3>
          <p style="margin-top:6px;font-size:13.5px;color:var(--text-secondary);">عکس های ناخن، مژه و رنگ مو را با قیمت در صفحه خودتان بگذارید تا مشتری راحت انتخاب کند.</p>
        </div>

        <div class="petal-card">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#C85A7C" stroke-width="1.8" style="margin-bottom:12px;"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <h3 class="title-md">حذف کنسلی بدون خبر</h3>
          <p style="margin-top:6px;font-size:13.5px;color:var(--text-secondary);">تا بیعانه پرداخت نشود وقتی بسته نمی شود و یک روز قبل پیامک یادآور می رود.</p>
        </div>

        <div class="petal-card">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#C85A7C" stroke-width="1.8" style="margin-bottom:12px;"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
          <h3 class="title-md">هدیه تولد برای مشتریان</h3>
          <p style="margin-top:6px;font-size:13.5px;color:var(--text-secondary);">در روز تولد مشتری خودکار پیامک تبریک همراه با تخفیف ویژه سالن ارسال می شود.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- BEFORE VS AFTER -->
  <section class="section-pad" style="padding-top:10px;">
    <div class="container">
      <div class="compare-beauty reveal">
        <div class="cb-col">
          <strong style="font-size:16px;color:#B04768;display:block;margin-bottom:14px;">بدون یکجا</strong>
          <ul style="list-style:none;display:grid;gap:12px;font-size:14px;color:var(--text-secondary);">
            <li>— ساعت ها پاسخ به دایرکت در آخر شب</li>
            <li>— دردسر چک کردن فیش های کارت به کارت</li>
            <li>— خالی ماندن صندلی به خاطر نیامدن مشتری</li>
          </ul>
        </div>
        <div class="cb-col after">
          <strong style="font-size:16px;color:#F8C5D6;display:block;margin-bottom:14px;">با یکجا</strong>
          <ul style="list-style:none;display:grid;gap:12px;font-size:14px;color:#FCEEF3;">
            <li>— مشتری خودش ساعت خالی را برمی دارد</li>
            <li>— بیعانه مستقیم به حسابتان می آید</li>
            <li>— هر همکار تقویم و حساب کتاب جدا دارد</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  
@endsection
