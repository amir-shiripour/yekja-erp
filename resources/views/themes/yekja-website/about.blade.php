@extends('themes.yekja-website.layout')

@section('title', 'درباره یکجا | پلتفرم یکپارچه مدیریت کسب‌وکارهای ایرانی')

@section('meta')
  <meta name="description" content="داستان شکل‌گیری یکجا؛ چرا یک سیستم مدیریت اشتراکی ساختیم تا هر کسب‌وکاری بدون هزینه سنگین طراحی سایت بتواند آنلاین نوبت بگیرد و بفروشد." />
  <link rel="canonical" href="https://yekja.app/about" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="درباره یکجا | پلتفرم یکپارچه مدیریت کسب‌وکارهای ایرانی" />
  <meta property="og:description" content="آشنایی با ماموریت، تیم و چشم‌انداز سامانه مدیریت یکپارچه کسب‌وکار یکجا." />
  <meta property="og:url" content="https://yekja.app/about" />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      { "@type": "AboutPage", "name": "درباره سامانه نرم‌افزاری یکجا", "url": "https://yekja.app/about", "inLanguage": "fa-IR" },
      { "@type": "BreadcrumbList", "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "خانه", "item": "https://yekja.app/" },
        { "@type": "ListItem", "position": 2, "name": "درباره ما", "item": "https://yekja.app/about" }
      ]}
    ]
  }
  </script>
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/pages.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
@endpush

@section('content')
  <section class="page-hero">
    <div class="container page-hero-inner">
      <span class="eyebrow">درباره ما</span>
      <h1>ساخته شده برای نظم و رشد کسب‌وکارها</h1>
      <p>
        یکجا با هدف حذف پیچیدگی‌های فنی و هزینه‌های چندباره برای صاحبان مشاغل ایرانی طراحی شده است؛ تا هر کسب‌وکار خدماتی یا فروشگاهی در کمتر از ۵ دقیقه صاحب سیستم حرفه‌ای خودش شود.
      </p>
    </div>
  </section>

  <section class="page-band">
    <div class="container">
      <h2 class="section-h2" style="margin-bottom:22px;">ارزش‌های کلیدی یکجا</h2>
      <div class="cards-grid-3">
        <div class="yk-card">
          <div class="yk-card-ico">🎯</div>
          <h3>ماموریت ما</h3>
          <p>یکپارچه‌سازی تمام ابزارهای ضروری روزمره—از وب‌سایت و نوبت‌دهی تا فروش و حسابداری—در یک پنل ساده و فارسی‌زبان.</p>
        </div>
        <div class="yk-card">
          <div class="yk-card-ico">⚡</div>
          <h3>سادگی بدون پیچیدگی</h3>
          <p>هر بخشی از پنل یکجا طوری طراحی شده که بدون نیاز به دانش فنی یا استخدام ادمین، با موبایل خودتان مدیریتش کنید.</p>
        </div>
        <div class="yk-card">
          <div class="yk-card-ico">🛡️</div>
          <h3>امنیت و زیرساخت بومی</h3>
          <p>اطلاعات مشتریان و حساب‌های مالی شما روی سرورهای امن داخلی نگهداری می‌شود و حتی در شرایط اینترنت ملی هم فعال می‌ماند.</p>
        </div>
      </div>
    </div>
  </section>

  
@endsection
