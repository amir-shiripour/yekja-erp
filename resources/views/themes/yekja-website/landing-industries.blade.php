@extends('themes.yekja-website.layout')

@section('title', 'یکجا برای همه مشاغل | از مطب و وکالت تا فروشگاه و سالن زیبایی')

@section('meta')
  <meta name="description" content="فرقی ندارد شغلتان چیست؛ یکجا متناسب با کسب‌وکار شما (مطب و کلینیک، دفتر وکالت، فروشگاه اینستاگرامی، سالن زیبایی، املاک و آموزشگاه) به‌صورت ماژولار چیده می‌شود." />
  <link rel="canonical" href="https://yekja.app/solutions" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="یکجا برای همه مشاغل | مطب، وکالت، فروشگاه و خدمات" />
  <meta property="og:description" content="سیستم نوبت‌دهی، فروشگاه آنلاین و سایت اختصاصی متناسب با صنف و کسب‌وکار شما در یکجا." />
  <meta property="og:url" content="https://yekja.app/solutions" />
  <meta name="twitter:card" content="summary_large_image" />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      { "@type": "CollectionPage", "name": "راهکارهای یکجا برای مشاغل مختلف", "url": "https://yekja.app/solutions", "inLanguage": "fa-IR" },
      { "@type": "BreadcrumbList", "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "خانه", "item": "https://yekja.app/" },
        { "@type": "ListItem", "position": 2, "name": "مناسب شغل شما", "item": "https://yekja.app/solutions" }
      ]}
    ]
  }
  </script>
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
  <style>
    .ind-nav { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
    .ind-row { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 40px; align-items: center; }
    @media (max-width: 860px) { .ind-row { grid-template-columns: 1fr; gap: 24px; } }
    .ind-list { margin-top: 14px; list-style: none; display: grid; gap: 8px; font-size: 14px; }
  </style>
@endpush

@section('content')
  <section class="section-pad dot-backdrop" style="padding-bottom:40px;border-bottom:1px solid var(--border-subtle);">
    <div class="container">
      <div class="eyebrow">مناسب شغل شما</div>
      <h1 class="hero-h1" style="margin-top:12px;">نوبت‌دهی و پرداخت برای هر شغلی</h1>
      <div class="ind-nav">
        <a href="#clinic" class="btn btn-navy btn-sm">مطب و کلینیک</a>
        <a href="#legal" class="btn btn-ghost btn-sm">وکالت و مشاوره</a>
        <a href="#store" class="btn btn-ghost btn-sm">فروشگاه اینستاگرامی</a>
      </div>
    </div>
  </section>

  <!-- CLINIC -->
  <section id="clinic" class="section-pad" style="background:var(--bg-surface);border-bottom:1px solid var(--border-subtle);">
    <div class="container ind-row">
      <div class="reveal">
        <span class="tag-teal">مطب و کلینیک</span>
        <h2 class="section-h2" style="margin-top:10px;">نوبت‌دهی آنلاین بدون معطلی تلفن</h2>
        <p style="margin-top:10px;color:var(--text-secondary);">بیمار ساعت خالی پزشک را می بیند، پیش پرداخت را می دهد و پیامک آدرس مطب را می گیرد.</p>
        <ul class="ind-list">
          <li>— ساعت هر پزشک جداگانه دیده می شود</li>
          <li>— جلوگیری از خالی ماندن وقت مطب</li>
          <li>— پیامک یادآوری یک روز قبل از ویزیت</li>
        </ul>
        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
          <a href="{{ url('/') }}#signup" class="btn btn-gold">شروع رایگان</a>
          <a href="{{ url('/demo-booking') }}" class="btn btn-ghost">نمونه صفحه رزرو</a>
        </div>
      </div>
      <div style="text-align:center;" data-okto-parallax>
        <img src="{{ asset('themes/yekja-website/images/01-medical-clinic.webp') }}" alt="مطب و کلینیک" class="okto-cutout okto-float" data-parallax-target style="width:230px;margin:0 auto;" width="289" height="350" loading="lazy" decoding="async" />
        <div class="okto-floor-shadow" style="width:130px;margin:6px auto 0;"></div>
      </div>
    </div>
  </section>

  <!-- LEGAL -->
  <section id="legal" class="section-pad" style="border-bottom:1px solid var(--border-subtle);">
    <div class="container ind-row">
      <div style="text-align:center;" data-okto-parallax>
        <img src="{{ asset('themes/yekja-website/images/okto-lawyer-suit.webp') }}" alt="اوکتو با کت و شلوار وکالت" class="okto-cutout okto-float" data-parallax-target style="width:240px;margin:0 auto;" width="591" height="680" loading="lazy" decoding="async" />
        <div class="okto-floor-shadow" style="width:140px;margin:6px auto 0;"></div>
      </div>
      <div class="reveal">
        <span class="tag-gold">دفاتر وکالت و مشاوره</span>
        <h2 class="section-h2" style="margin-top:10px;">رزرو جلسه همراه با حق مشاوره</h2>
        <p style="margin-top:10px;color:var(--text-secondary);">به جای فرستادن شماره کارت در چت، لینک دفتر خودتان را بدهید تا موکل وقت بگیرد و پرداخت کند.</p>
        <ul class="ind-list">
          <li>— زمان بندی منظم جلسه های ۳۰ یا ۶۰ دقیقه ای</li>
          <li>— ارسال کد پیگیری رسمی برای موکل</li>
          <li>— امکان اتصال به دامنه اختصاصی شما</li>
        </ul>
        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
          <a href="{{ url('/') }}#signup" class="btn btn-gold">شروع رایگان</a>
          <a href="{{ url('/pricing') }}" class="btn btn-ghost">دیدن قیمت ها</a>
        </div>
      </div>
    </div>
  </section>

  <!-- STORE -->
  <section id="store" class="section-pad" style="background:var(--bg-surface);">
    <div class="container ind-row">
      <div class="reveal">
        <span class="tag-teal">فروشگاه های اینستاگرامی</span>
        <h2 class="section-h2" style="margin-top:10px;">فروش راحت بدون دایرکت طولانی</h2>
        <p style="margin-top:10px;color:var(--text-secondary);">لینک خرید را در استوری بگذارید تا مشتری آدرس بدهد، پول را آنلاین بپردازد و کد رهگیری بگیرد.</p>
        <ul class="ind-list">
          <li>— دریافت دقیق نام، موبایل و کد پستی خریدار</li>
          <li>— پرداخت مستقیم به حساب شما</li>
          <li>— ارسال پیامک تایید سفارش</li>
        </ul>
        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
          <a href="{{ url('/') }}#signup" class="btn btn-gold">شروع رایگان</a>
          <a href="{{ url('/') }}" class="btn btn-ghost">صفحه اصلی</a>
        </div>
      </div>
      <div style="text-align:center;" data-okto-parallax>
        <img src="{{ asset('themes/yekja-website/images/okto-shop-merchant.webp') }}" alt="اوکتو فروشگاه آنلاین" class="okto-cutout okto-float" data-parallax-target style="width:245px;margin:0 auto;" width="649" height="680" loading="lazy" decoding="async" />
        <div class="okto-floor-shadow" style="width:140px;margin:6px auto 0;"></div>
      </div>
    </div>
  </section>

  
@endsection
