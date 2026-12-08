@extends('themes.yekja-website.layout')

@section('title', 'آموزش ساخت سایت، فروشگاه و نوبت‌دهی در یکجا (در ۵ دقیقه)')

@section('meta')
  <meta name="description" content="راهنمای گام‌به‌گام ثبت‌نام رایگان، انتخاب ماژول‌های دلخواه، تعریف خدمات یا محصولات، احراز هویت آنلاین و انتشار لینک اختصاصی در یکجا." />
  <link rel="canonical" href="https://yekja.app/guide" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="آموزش ساخت سایت، فروشگاه و نوبت‌دهی در یکجا (در ۵ دقیقه)" />
  <meta property="og:description" content="در ۴ قدم ساده صفحه اختصاصی کسب‌وکارتان را در یکجا بسازید و اولین نوبت یا سفارش آنلاین را دریافت کنید." />
  <meta property="og:url" content="https://yekja.app/guide" />
  <meta name="twitter:card" content="summary" />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "HowTo",
        "name": "آموزش راه‌اندازی کسب‌وکار آنلاین در سامانه یکجا",
        "description": "راه‌اندازی صفحه اختصاصی، نوبت‌دهی، فروشگاه و اتصال روش‌های پرداخت در ۴ گام ساده.",
        "step": [
          { "@type": "HowToStep", "position": 1, "name": "ثبت‌نام با شماره موبایل و انتخاب صنف" },
          { "@type": "HowToStep", "position": 2, "name": "تعریف خدمات، محصولات و ساعت کاری" },
          { "@type": "HowToStep", "position": 3, "name": "تنظیم روش پرداخت و احراز هویت آنلاین" },
          { "@type": "HowToStep", "position": 4, "name": "انتشار لینک در بیو اینستاگرام و گوگل" }
        ]
      },
      {
        "@type": "BreadcrumbList",
        "itemListElement": [
          { "@type": "ListItem", "position": 1, "name": "خانه", "item": "https://yekja.app/" },
          { "@type": "ListItem", "position": 2, "name": "راهنمای استفاده", "item": "https://yekja.app/guide" }
        ]
      }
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
  <main>
    <section class="page-hero">
      <div class="container page-hero-inner">
        <span class="eyebrow">راهنمای شروع سریع</span>
        <h1>راهنمای راه‌اندازی سریع در یکجا</h1>
        <p>برای شروع با یکجا نیازی به دانش فنی ندارید. این ۴ گام ساده را طی کنید تا در کمتر از ۵ دقیقه اولین نوبت یا سفارش آنلاین خود را دریافت کنید.</p>
      </div>
    </section>

    <section class="page-band">
      <div class="container">
        <h2 class="section-h2" style="margin-bottom:24px;">۴ گام تا فعال‌سازی صفحه شما</h2>
        <div class="cards-grid-2">
          <div class="yk-card">
            <div class="yk-card-ico num">۱</div>
            <h3>ثبت‌نام و انتخاب ماژول‌ها</h3>
            <p>شماره موبایل خودتان را وارد کنید و نوع کسب‌وکار (سالن زیبایی، مطب، فروشگاه، دفتر وکالت و...) و ماژول‌های دلخواهتان را انتخاب کنید تا پنل اختصاصی شما ساخته شود.</p>
          </div>
          <div class="yk-card">
            <div class="yk-card-ico num">۲</div>
            <h3>تعریف خدمات و ساعت کاری</h3>
            <p>لیست خدمات با مدت‌زمان و قیمت، یا محصولات فروشگاه را اضافه کنید و روزها و ساعات کاری خودتان و پرسنل را مشخص کنید.</p>
          </div>
          <div class="yk-card">
            <div class="yk-card-ico num">۳</div>
            <h3>تنظیم پرداخت و احراز هویت</h3>
            <p>در پلن رایگان بلافاصله با پرداخت حضوری و کارت‌به‌کارت (آپلود فیش) شروع کنید. برای دریافت آنلاین بیعانه نوبت روی زیرآدرس یکجا، احراز هویت آنلاین (تطبیق کدملی و شماره شبا) را در ۲ دقیقه انجام دهید. برای فروشگاه کالا و دامنه اختصاصی نیز درگاه مستقل خودتان را متصل کنید.</p>
          </div>
          <div class="yk-card">
            <div class="yk-card-ico num">۴</div>
            <h3>انتشار لینک در اینستاگرام و گوگل</h3>
            <p>لینک اختصاصی صفحه خودتان را در بیو اینستاگرام، استوری، واتساپ و گوگل مپ بگذارید تا مشتریان به‌صورت ۲۴ ساعته نوبت بگیرند و سفارش ثبت کنند.</p>
          </div>
        </div>
      </div>
    </section>
  </main>

  
@endsection
