@extends('themes.yekja-website.layout')

@section('title', 'امکانات یکجا | سایت‌ساز، نوبت‌دهی، فروشگاه و CRM یکپارچه')

@section('meta')
  <meta name="description" content="آشنایی با ماژول‌های اشتراکی یکجا: سایت‌ساز سئوشده، دریافت آنلاین بیعانه نوبت با درگاه امن یکجا، فروشگاه‌ساز با اتصال سریع درگاه اختصاصی، حسابداری ساده و باشگاه مشتریان." />
  <link rel="canonical" href="https://yekja.app/features" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="امکانات یکجا | سایت‌ساز، نوبت‌دهی، فروشگاه و CRM یکپارچه" />
  <meta property="og:description" content="تمام ماژول‌های مدیریت کسب‌وکار در یک پنل اشتراکی: سایت اختصاصی، نوبت‌دهی آنلاین با بیعانه امن، فروشگاه‌ساز، حسابداری و باشگاه مشتریان." />
  <meta property="og:url" content="https://yekja.app/features" />
  <meta name="twitter:card" content="summary_large_image" />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "WebPage",
        "name": "امکانات و ماژول‌های سامانه یکجا",
        "url": "https://yekja.app/features",
        "inLanguage": "fa-IR"
      },
      {
        "@type": "BreadcrumbList",
        "itemListElement": [
          { "@type": "ListItem", "position": 1, "name": "خانه", "item": "https://yekja.app/" },
          { "@type": "ListItem", "position": 2, "name": "امکانات یکجا", "item": "https://yekja.app/features" }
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
        <span class="eyebrow">امکانات ماژولار یکجا</span>
        <h1>سیستم مدیریت یکپارچه همه مشاغل</h1>
        <p>
          به‌جای پرداخت هزینه‌های سنگین برای سایت‌ساز، نرم‌افزار حسابداری، پنل پیامکی و سیستم نوبت‌دهی جداگانه، تمام این ابزارها در یکجا به‌صورت ماژولار و متناسب با شغل شما آماده است؛ می‌توانید فقط یک ماژول یا همه را هم‌زمان فعال کنید.
        </p>
        <div style="margin-top:22px;display:flex;flex-wrap:wrap;gap:12px;">
          <a href="{{ url('/') }}#signup" class="btn btn-gold">شروع رایگان همیشگی</a>
          <a href="{{ url('/pricing') }}" class="btn btn-ghost">مشاهده تعرفه‌ها</a>
        </div>
      </div>
    </section>

    <section id="booking" class="page-band">
      <div class="container">
        <h2 class="section-h2" style="margin-bottom:24px;">۶ ماژول کلیدی در یک پنل ساده</h2>
        <div class="cards-grid-3">
          <div class="yk-card">
            <div class="yk-card-ico">📅</div>
            <h3>نوبت‌دهی آنلاین و بیعانه امن</h3>
            <p>مشتریان ۲۴ ساعته از روی صفحه اختصاصی شما زمان خالی پرسنل را می‌بینند، نوبت رزرو می‌کنند و پیامک یادآور خودکار می‌گیرند. در پلن‌های پولی روی زیرآدرس یکجا، پس از احراز هویت سریع آنلاین، درگاه تسهیم رسمی یکجا برای دریافت بیعانه فعال می‌شود.</p>
          </div>
          <div id="store" class="yk-card">
            <div class="yk-card-ico">🛍️</div>
            <h3>فروشگاه‌ساز و سبد خرید</h3>
            <p>محصولات خود را با قیمت، تنوع رنگ و سایز و موجودی انبار ثبت کنید؛ از روز اول با کارت‌به‌کارت (آپلود فیش) و پرداخت در محل بفروشید و درگاه بانکی و اینماد اختصاصی خودتان را در چند کلیک روی دامنه مستقل متصل کنید.</p>
          </div>
          <div id="accounting" class="yk-card">
            <div class="yk-card-ico">📊</div>
            <h3>حسابداری ساده و سود خالص</h3>
            <p>تمام درآمدها، بیعانه‌ها، فروش‌ها، هزینه‌های روزانه و پورسانت پرسنل به‌صورت خودکار ثبت می‌شود تا در هر لحظه گزارش دقیق دخل و خرج و سود واقعی کسب‌وکارتان را ببینید.</p>
          </div>
          <div id="crm" class="yk-card">
            <div class="yk-card-ico">🎁</div>
            <h3>باشگاه مشتریان و سکه وفاداری</h3>
            <p>شماره مشتریان خودکار ذخیره می‌شود؛ می‌توانید با هر خرید یا نوبت امتیاز وفاداری و کد تخفیف بدهید، پیامک تبریک تولد خودکار بفرستید و مشتریان قدیمی را دوباره برگردانید.</p>
          </div>
          <div class="yk-card">
            <div class="yk-card-ico">📍</div>
            <h3>پیامک محله‌ای (LBS) و سئو</h3>
            <p>ارسال پیامک هدفمند به محدوده جغرافیایی کسب‌وکار شما، همراه با ساختار سئوشده صفحات و حضور در موتور جستجوی مشاغل شهری یکجا برای جذب مشتریان جدید از گوگل.</p>
          </div>
          <div class="yk-card">
            <div class="yk-card-ico">🇮🇷</div>
            <h3>پایداری حتی با اینترنت ملی</h3>
            <p>میزبانی روی سرورهای پرسرعت داخلی ایران؛ حتی در زمان اختلال اینترنت بین‌الملل، پنل مدیریت، فروشگاه و صفحه نوبت‌دهی شما بدون قطعی و با سرعت بالا کار می‌کند.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="page-band" style="padding-top:0;">
      <div class="container">
        <div class="prose-card">
          <div>
            <h2>شفافیت کامل در پرداخت و امنیت مالی</h2>
            <p>برای حفظ امنیت تراکنش‌های شما و مشتریان، در <a href="{{ url('/pricing') }}">پلن رایگان همیشگی</a> روش‌های پرداخت حضوری و کارت‌به‌کارت با آپلود فیش فعال است. برای کسب‌وکارهای خدماتی در پلن‌های پولی روی زیرآدرس یکجا، پس از احراز هویت آنلاین (KYC)، درگاه تسهیم رسمی یکجا فعال شده و مبلغ بیعانه ۲۴ ساعت پس از انجام نوبت به شبای احرازشده شما واریز می‌گردد. برای فروشگاه‌های کالای فیزیکی و دامنه‌های اختصاصی نیز اتصال مستقیم درگاه مستقل شما فراهم است. جزئیات کامل را در صفحه <a href="{{ url('/terms') }}">قوانین و مقررات</a> بخوانید.</p>
          </div>
        </div>
      </div>
    </section>
  </main>

  
@endsection
