@extends('themes.yekja-website.layout')

@section('title', 'تماس با پشتیبانی یکجا | مشاوره و راه‌اندازی رایگان')

@section('meta')
  <meta name="description" content="سوالات خود درباره ساخت سایت، فروشگاه یا نوبت‌دهی در یکجا را از ما بپرسید. پشتیبانی تلفنی، واتساپ، تلگرام و راه‌اندازی رایگان ۱۵ دقیقه‌ای." />
  <link rel="canonical" href="https://yekja.app/contact" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="تماس با پشتیبانی یکجا | مشاوره و راه‌اندازی رایگان" />
  <meta property="og:description" content="راه‌های ارتباطی، شماره تماس پشتیبانی و فرم ارسال پیام به تیم یکجا." />
  <meta property="og:url" content="https://yekja.app/contact" />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      { "@type": "ContactPage", "name": "تماس با پشتیبانی یکجا", "url": "https://yekja.app/contact", "inLanguage": "fa-IR" },
      { "@type": "BreadcrumbList", "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "خانه", "item": "https://yekja.app/" },
        { "@type": "ListItem", "position": 2, "name": "تماس با ما", "item": "https://yekja.app/contact" }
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
      <span class="eyebrow">تماس با ما</span>
      <h1>همراه راه‌اندازی کسب‌وکار شما هستیم</h1>
      <p>از شنبه تا پنجشنبه، ساعت ۹ تا ۲۱ تیم پشتیبانی و مشاوره‌ی راه‌اندازی یکجا آماده راهنمایی شماست.</p>
    </div>
  </section>

  <section class="page-band">
    <div class="container contact-split">
      <div class="yk-card">
        <h2 class="title-md" style="margin-bottom:14px;">ارسال پیام به پشتیبانی</h2>
        <form class="yk-form-grid" onsubmit="event.preventDefault();document.getElementById('contactDone').style.display='block';this.reset();">
          <div class="yk-field">
            <label for="cName">نام و نام خانوادگی</label>
            <input id="cName" class="yk-input" type="text" placeholder="مثلاً سارا محمدی" required />
          </div>
          <div class="yk-field">
            <label for="cPhone">شماره موبایل</label>
            <input id="cPhone" class="yk-input num" type="tel" dir="rtl" placeholder="۰۹۱۲۳۴۵۶۷۸۹" required />
          </div>
          <div class="yk-field">
            <label for="cMsg">متن پیام</label>
            <textarea id="cMsg" class="yk-textarea" rows="4" placeholder="سوال یا درخواست خود را بنویسید..." required></textarea>
          </div>
          <button type="submit" class="btn btn-gold" style="width:100%;justify-content:center;">ارسال پیام</button>
          <div id="contactDone" style="display:none;background:var(--teal-50);color:var(--teal-700);padding:12px 14px;border-radius:12px;font-size:13.5px;font-weight:700;">
            پیام شما با موفقیت ثبت شد؛ همکاران ما به‌زودی با شما تماس می‌گیرند.
          </div>
        </form>
      </div>

      <div style="display:grid;gap:18px;">
        <div class="yk-card">
          <div class="yk-card-ico">📞</div>
          <h3>تلفن پشتیبانی</h3>
          <p class="num" style="font-size:18px;font-weight:800;color:var(--text-heading);">۰۲۱-۹۱۰۱۵۶۷۸</p>
          <p style="margin-top:4px;">شنبه تا پنجشنبه، ساعت ۹ صبح تا ۲۱ شب</p>
        </div>
        <div class="yk-card">
          <div class="yk-card-ico">💬</div>
          <h3>تلگرام و اینستاگرام</h3>
          <p>پاسخگویی سریع در پیام‌رسان‌ها با شناسه‌ی <span class="en" style="font-weight:700;">@yekja.app</span></p>
        </div>
        <div class="yk-card">
          <div class="yk-card-ico">📍</div>
          <h3>دفتر مرکزی</h3>
          <p>تهران، مجتمع فناوری و نوآوری، واحد توسعه سامانه یکجا</p>
        </div>
      </div>
    </div>
  </section>

  
@endsection
