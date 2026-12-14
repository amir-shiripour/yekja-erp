@extends('themes.yekja-website.layout')

@section('title', 'یکجا | سایت‌ساز، فروشگاه‌ساز و سامانه نوبت‌دهی آنلاین')

@section('meta')
  <meta name="description" content="ساخت سایت سئوشده، سامانه نوبت‌دهی آنلاین با دریافت بیعانه امن یکجا، فروشگاه اینترنتی، حسابداری ساده و باشگاه مشتریان در ۵ دقیقه. شروع رایگان همیشگی!" />
  <link rel="canonical" href="https://yekja.app/" />
  <meta name="robots" content="index, follow, max-image-preview:large" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="یکجا | سایت‌ساز، فروشگاه‌ساز و سامانه نوبت‌دهی آنلاین" />
  <meta property="og:description" content="همه ابزارهای کسب‌وکار شما در یکجا: سایت اختصاصی، نوبت‌دهی با درگاه بیعانه آماده یکجا، فروشگاه آنلاین، حسابداری ساده و باشگاه مشتریان. شروع رایگان همیشگی." />
  <meta property="og:url" content="https://yekja.app/" />
  <meta property="og:image" content="https://yekja.app/images/og-yekja-home.webp" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="یکجا | سایت‌ساز، فروشگاه‌ساز و سامانه نوبت‌دهی آنلاین" />
  <meta name="twitter:description" content="دریافت آنلاین بیعانه نوبت با درگاه امن یکجا + فروشگاه‌ساز، سایت‌ساز و باشگاه مشتریان. شروع رایگان همیشگی." />
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "Organization",
        "@id": "https://yekja.app/#organization",
        "name": "یکجا",
        "alternateName": "Yekja",
        "url": "https://yekja.app/",
        "logo": { "@type": "ImageObject", "url": "https://yekja.app/images/yekja-logo.png" },
        "description": "سامانه مدیریت یکپارچه کسب‌وکار اشتراکی شامل سایت‌ساز، سامانه نوبت‌دهی آنلاین با دریافت بیعانه امن، فروشگاه‌ساز آنلاین، حسابداری ساده و باشگاه مشتریان.",
        "sameAs": ["https://instagram.com/yekja.app"]
      },
      {
        "@type": "WebSite",
        "@id": "https://yekja.app/#website",
        "url": "https://yekja.app/",
        "name": "یکجا",
        "inLanguage": "fa-IR",
        "publisher": { "@id": "https://yekja.app/#organization" }
      },
      {
        "@type": "SoftwareApplication",
        "name": "پلتفرم یکجا (Yekja)",
        "applicationCategory": "BusinessApplication",
        "operatingSystem": "Web, iOS, Android",
        "url": "https://yekja.app/",
        "offers": {
          "@type": "AggregateOffer",
          "priceCurrency": "IRR",
          "lowPrice": "0",
          "highPrice": "12900000",
          "offerCount": "4"
        }
      },
      {
        "@type": "FAQPage",
        "mainEntity": [
          {
            "@type": "Question",
            "name": "دریافت آنلاین بیعانه نوبت و اتصال درگاه فروشگاه در یکجا چگونه است؟",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "در پلن رایگان می‌توانید بلافاصله با پرداخت حضوری و کارت‌به‌کارت (آپلود فیش) شروع کنید. برای نوبت‌دهی و خدمات در پلن‌های پولی روی زیرآدرس yekja.app، پس از احراز هویت سریع آنلاین می‌توانید درگاه تسهیم رسمی یکجا را فعال کنید. برای فروشگاه کالای فیزیکی و دامنه‌های اختصاصی نیز می‌توانید درگاه و اینماد اختصاصی خود را متصل کنید."
            }
          },
          {
            "@type": "Question",
            "name": "پول بیعانه نوبت‌ها چه زمانی به حساب ما واریز می‌شود؟",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "در تراکنش‌های بیعانه نوبت از طریق درگاه تسهیم یکجا، مبلغ تا ۲۴ ساعت پس از تاریخ و ساعت انجام نوبت در حالت امانی باقی می‌ماند و در صورت نبود لغو یا شکایت، در سیکل پایا پرداخت‌یار رسمی شاپرک مستقیماً به شماره شبای احرازشده شما واریز می‌گردد."
            }
          }
        ]
      }
    ]
  }
  </script>
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/hero.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/comparison.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/simulator.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/modules-showcase.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/carousel-protools.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/plan-advisor.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
@endpush

@section('content')
  <!-- 1. HERO: ULTRA-CLEAN, 3-SECOND CLARITY + INLINE MOBILE SIGNUP -->
  <section id="signup" class="hero-wrap">
    <div class="container hero-grid">
      <div class="hero-copy-col">
        <h1 class="hero-h1">
          همه چی رو <span class="hero-accent"><span class="hero-peek-wrap" aria-hidden="true"><img src="{{ asset('themes/yekja-website/images/okto-portrait-master-transparent.webp') }}" alt="" class="hero-accent-mascot" width="1024" height="1024" loading="lazy" decoding="async" /></span>یکجا</span> مدیریت کن...
        </h1>

        <p class="hero-lead">
          از مدیریت مشتریان و فروش گرفته تا حساب و کتاب، دریافت و پرداخت، نوبت دهی و پیامک های خودکار و همه ابزارهای مورد نیاز کسب و کارت را در یک داشبورد داشته باش. بدون نرم افزارهای پراکنده، بدون پیچیدگی، فقط با یک اشتراک ساده.
        </p>

        <form class="signup-box" method="GET" action="{{ route('login') }}">
          <input id="heroPhone" name="identifier" type="tel" class="num" placeholder="شماره موبایل خودتان را وارد کنید..." aria-label="شماره موبایل" required />
          <button type="submit" class="btn btn-gold btn-lg">شروع رایگان</button>
        </form>
      </div>

      <!-- HERO VISUAL WITH LIVE UPWARD NOTIFICATION STREAM -->
      <div class="searchbar-stage">
        <img src="{{ asset('themes/yekja-website/images/okto-hero-searchbar.webp') }}" alt="صفحه اختصاصی کسب‌وکار شما در یکجا" width="1024" height="571" fetchpriority="high" decoding="async" />

        <div class="hero-live-feed" aria-label="رویدادهای زنده سیستم">
          <div class="hero-feed-track">
            <div class="feed-pill">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--teal-50);color:var(--teal-700);">📅</div>
                <div><strong>نوبت جدید ثبت شد</strong><span>سحر احمدی • رنگ و لایت</span></div>
              </div>
              <span class="tag-teal num">ساعت ۱۶:۳۰</span>
            </div>
            <div class="feed-pill">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--gold-100);color:var(--gold-900);">💳</div>
                <div><strong>بیعانه شاپرک واریز شد</strong><span>از خانم کریمی</span></div>
              </div>
              <span class="num" style="color:var(--teal-700);font-weight:800;">+ ۲۵۰,۰۰۰ ت</span>
            </div>
            <div class="feed-pill">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--navy-50);color:var(--navy-800);">🛍️</div>
                <div><strong>فروش آنلاین محصول</strong><span>سرم مراقبت پوست</span></div>
              </div>
              <span class="num" style="color:var(--teal-700);font-weight:800;">+ ۹۸۰,۰۰۰ ت</span>
            </div>
            <div class="feed-pill">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--teal-50);color:var(--teal-700);">👀</div>
                <div><strong>بازدید امروز سایت شما</strong><span>جستجوی گوگل</span></div>
              </div>
              <span class="tag-teal num">۴۸۲ نفر</span>
            </div>
            <div class="feed-pill">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--gold-100);color:var(--gold-900);">✉️</div>
                <div><strong>پیامک یادآور خودکار</strong><span>برای نوبت‌های فردا</span></div>
              </div>
              <span class="tag-gold num">۸ مشتری</span>
            </div>
            <div class="feed-pill">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--navy-50);color:var(--navy-800);">🏦</div>
                <div><strong>تسویه مستقیم شاپرک</strong><span>واریز به شماره شبا</span></div>
              </div>
              <span class="num" style="color:var(--teal-700);font-weight:800;">+ ۴,۲۰۰,۰۰۰ ت</span>
            </div>

            <!-- Duplicate for seamless infinite loop -->
            <div class="feed-pill" aria-hidden="true">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--teal-50);color:var(--teal-700);">📅</div>
                <div><strong>نوبت جدید ثبت شد</strong><span>سحر احمدی • رنگ و لایت</span></div>
              </div>
              <span class="tag-teal num">ساعت ۱۶:۳۰</span>
            </div>
            <div class="feed-pill" aria-hidden="true">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--gold-100);color:var(--gold-900);">💳</div>
                <div><strong>بیعانه شاپرک واریز شد</strong><span>از خانم کریمی</span></div>
              </div>
              <span class="num" style="color:var(--teal-700);font-weight:800;">+ ۲۵۰,۰۰۰ ت</span>
            </div>
            <div class="feed-pill" aria-hidden="true">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--navy-50);color:var(--navy-800);">🛍️</div>
                <div><strong>فروش آنلاین محصول</strong><span>سرم مراقبت پوست</span></div>
              </div>
              <span class="num" style="color:var(--teal-700);font-weight:800;">+ ۹۸۰,۰۰۰ ت</span>
            </div>
            <div class="feed-pill" aria-hidden="true">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--teal-50);color:var(--teal-700);">👀</div>
                <div><strong>بازدید امروز سایت شما</strong><span>جستجوی گوگل</span></div>
              </div>
              <span class="tag-teal num">۴۸۲ نفر</span>
            </div>
            <div class="feed-pill" aria-hidden="true">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--gold-100);color:var(--gold-900);">✉️</div>
                <div><strong>پیامک یادآور خودکار</strong><span>برای نوبت‌های فردا</span></div>
              </div>
              <span class="tag-gold num">۸ مشتری</span>
            </div>
            <div class="feed-pill" aria-hidden="true">
              <div class="feed-pill-main">
                <div class="feed-ico" style="background:var(--navy-50);color:var(--navy-800);">🏦</div>
                <div><strong>تسویه مستقیم شاپرک</strong><span>واریز به شماره شبا</span></div>
              </div>
              <span class="num" style="color:var(--teal-700);font-weight:800;">+ ۴,۲۰۰,۰۰۰ ت</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. INTERACTIVE PILL-TAB MODULE SHOWCASE (DIRECTLY BELOW HERO) -->
  <section id="all-in-one" class="section-pad" style="border-bottom:1px solid var(--border-subtle);">
    <div class="container">
      <div class="sec-head-center">
        <h2 class="section-h2">همه ابزارهای ضروری کسب‌وکار، در یک پنل ساده</h2>
      </div>

      <div class="mod-tabs-wrap">
        <div class="mod-tabs-shell" role="tablist" aria-label="ماژول‌های یکجا">
          <button class="mod-tab active" role="tab" onclick="setModuleTab('overview', this)">در یک نگاه</button>
          <button class="mod-tab" role="tab" onclick="setModuleTab('booking', this)">نوبت‌دهی</button>
          <button class="mod-tab" role="tab" onclick="setModuleTab('store', this)">فروشگاه</button>
          <button class="mod-tab" role="tab" onclick="setModuleTab('accounting', this)">حسابداری</button>
          <button class="mod-tab" role="tab" onclick="setModuleTab('crm', this)">باشگاه مشتریان</button>
        </div>
      </div>

      <div id="modPanel" class="mod-panel"></div>
    </div>
  </section>

  <!-- 2.5 PRO TOOLS SPOTLIGHT MATRIX (DIGIFY-STYLE) -->
  <section id="pro-tools" class="pro-tools-band">
    <div id="proToolsWall" class="pro-tools-wall" dir="ltr">
      <div id="proToolsRows"></div>
      <div id="proSpotlightVeil" class="pro-spotlight-veil" aria-hidden="true"></div>
    </div>

    <div class="pro-tools-overlay">
      <div class="container">
        <div class="pro-tools-copy">
          <h2 class="section-h2" style="color:#FFFFFF;font-size:clamp(19px,1.85vw,24px);">ابزارهای حرفه ای برای مسیر حرفه ای</h2>
          <p style="margin-top:12px;font-size:14.5px;color:#A8B3CF;line-height:1.9;text-align:justify;">
            رشد جدی نیازمند ابزارهای حرفه ای است. از نوبت دهی، درگاه شاپرک و فروشگاه آنلاین گرفته تا پیامک هدفمند LBS، حسابداری و باشگاه مشتریان؛ هر چه لازم دارید تا مثل یک برند بزرگ بدرخشید، اینجا یکجا جمع شده است.
          </p>
          <div style="margin-top:22px;">
            <a href="{{ route('login') }}" class="btn btn-gold">شروع رایگان</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. 3-WAY STRATEGIC COMPARISON TABLE -->
  <section id="comparison" class="section-pad" style="background:var(--bg-surface);">
    <div class="container">
      <div class="sec-head-center">
        <h2 class="section-h2" style="font-weight:900;line-height:1.5;">
          امکانات بیشتر، هزینه کمتر؛ <span style="color:var(--teal-700);">همه در یک اشتراک.</span>
        </h2>
      </div>

      <div class="compare-table-wrap">
        <table class="compare-table num">
          <thead>
            <tr>
              <th class="col-feature">امکانات مورد نیاز شما</th>
              <th class="col-else" style="color:var(--text-heading);">بدون یکجا</th>
              <th class="col-yekja">پلتفرم یکجا</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="col-feature">
                <strong>نوبت دهی آنلاین و تقویم</strong>
                <span>جای جواب دادن دایرکت تا دیروقت</span>
              </td>
              <td class="col-else"><span class="cmp-pill-else">محدود و گران</span></td>
              <td class="col-yekja"><span class="cmp-pill-yekja">✓ آماده و رایگان</span></td>
            </tr>
            <tr>
              <td class="col-feature">
                <strong>دریافت بیعانه آنلاین</strong>
                <span>جلوگیری از کنسلی بی خبر</span>
              </td>
              <td class="col-else"><span class="cmp-pill-else">کارت به کارت دستی</span></td>
              <td class="col-yekja"><span class="cmp-pill-yekja">✓ آنلاین</span></td>
            </tr>
            <tr>
              <td class="col-feature">
                <strong>فروشگاه آنلاین محصول</strong>
                <span>سفارش گیری ۲۴ ساعته کنار کار</span>
              </td>
              <td class="col-else"><span class="cmp-pill-else">۱۰ تا ۲۵ میلیون</span></td>
              <td class="col-yekja"><span class="cmp-pill-yekja">✓ آماده و رایگان</span></td>
            </tr>
            <tr>
              <td class="col-feature">
                <strong>درگاه بیعانه آماده (نوبت‌دهی)</strong>
                <span>پس از احراز هویت سریع آنلاین</span>
              </td>
              <td class="col-else"><span class="cmp-pill-else">راه‌اندازی جداگانه</span></td>
              <td class="col-yekja"><span class="cmp-pill-yekja">✓ آماده روی پنل</span></td>
            </tr>
            <tr>
              <td class="col-feature">
                <strong>پنل پیامک و یادآور نوبت</strong>
                <span>تبریک تولد و تبلیغ اطراف مغازه</span>
              </td>
              <td class="col-else"><span class="cmp-pill-else">۳ تا ۵ میلیون</span></td>
              <td class="col-yekja"><span class="cmp-pill-yekja">✓ رایگان</span></td>
            </tr>
            <tr>
              <td class="col-feature">
                <strong>حسابداری و گزارش سود</strong>
                <span>دخل و خرج و پورسانت همکار</span>
              </td>
              <td class="col-else"><span class="cmp-pill-else">نرم افزار گران و اکسل</span></td>
              <td class="col-yekja"><span class="cmp-pill-yekja">✓ آنلاین و رایگان</span></td>
            </tr>
            <tr>
              <td class="col-feature">
                <strong>جمع هزینه شروع</strong>
                <span>راه اندازی آماده در ۱۵ دقیقه</span>
              </td>
              <td class="col-else" style="font-size:13px;">+۲۰ میلیون حداقل + جداگانه برای هر کدام</td>
              <td class="col-yekja">
                <a href="{{ route('login') }}" class="btn btn-gold btn-sm">شروع رایگان</a>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- 3. INTERACTIVE MOBILE APP SIMULATOR -->
  <section id="live-demo" class="section-pad" style="background:var(--bg-surface);border-top:1px solid var(--border-subtle);border-bottom:1px solid var(--border-subtle);">
    <div class="container simple-panel-split">
      <div>
        <h2 class="section-h2" style="font-size:clamp(22px,2.2vw,30px);">
          همه جای دنیا به کسب و کارت دسترسی داری
          <span style="display:block;font-weight:500;font-size:clamp(15px,1.35vw,19px);color:var(--text-muted);margin-top:6px;">حتی با اینترنت ملی</span>
        </h2>
        <p style="margin-top:12px;font-size:15px;color:var(--text-secondary);line-height:1.9;">
          موبایل یا لپ تاپ را باز کنید و ببینید چقدر ساده است. همه اطلاعات مشتریان، نوبت ها و حساب و کتاب شما با امنیت کامل ذخیره می شود و هیچ وقت گم یا پاک نمی شود. در گوشی روبرو می توانید همین الان با یک نمونه واقعی کار کنید:
        </p>

        <div class="easy-points">
          <div class="easy-point">
            <span class="easy-num num">۱</span>
            <div>
              <strong style="display:block;font-size:14.5px;color:var(--text-heading);">دسترسی از کل دنیا با یک موبایل</strong>
              <span style="font-size:13.5px;color:var(--text-secondary);">چه در محل کار باشید چه در سفر، کل نوبت ها، سفارش ها و دخل و خرج داخل جیبتان است.</span>
            </div>
          </div>
          <div class="easy-point">
            <span class="easy-num num">۲</span>
            <div>
              <strong style="display:block;font-size:14.5px;color:var(--text-heading);">اطلاعات هیچ وقت گم یا پاک نمی شود</strong>
              <span style="font-size:13.5px;color:var(--text-secondary);">برعکس دفتر کاغذی یا گم شدن گوشی، تمام شماره مشتریان و حساب ها همیشه امن می ماند.</span>
            </div>
          </div>
          <div class="easy-point">
            <span class="easy-num num">۳</span>
            <div>
              <strong style="display:block;font-size:14.5px;color:var(--text-heading);">کارکرد بدون قطعی حتی با اینترنت ملی</strong>
              <span style="font-size:13.5px;color:var(--text-secondary);">به خاطر سرورهای پرسرعت داخلی، حتی اگر اینترنت بین الملل قطع شود پنل و نوبت دهی شما کار می کند.</span>
            </div>
          </div>
        </div>

        <div style="margin-top:24px;">
          <button type="button" class="btn btn-gold" onclick="openSimTrap('ثبت نام رایگان و ساخت پنل اختصاصی شما')">ثبت نام رایگان و ساخت پنل من</button>
        </div>
      </div>

      <!-- INTERACTIVE IPHONE HELD BY OKTO -->
      <div class="sim-phone-wrap reveal">
        <div class="sim-holder-stage">
          <div class="sim-screen">
            <div class="ios-notif" id="iosNotif">
              <div class="ios-notif-ico" id="iosNotifIco">✓</div>
              <div style="font-size:11px;line-height:1.5;">
                <strong id="iosNotifTitle" style="display:block;font-size:11.5px;">یکجا</strong>
                <span id="iosNotifBody" style="color:#CBD5E1;">پیام جدید</span>
              </div>
            </div>

            <div class="sms-fly" id="smsFly">لینک نوبت پیامک شد ↗</div>

            <div class="sim-statusbar">
              <span>9:41</span>
              <div class="sim-island"></div>
              <span>5G</span>
            </div>

            <div class="sim-app-head">
              <div style="display:flex;align-items:center;gap:6px;">
                <img src="{{ asset('themes/yekja-website/images/icon-512x512.webp') }}" width="22" height="22" style="border-radius:6px;" alt="یکجا" loading="lazy" decoding="async" />
                <strong style="font-size:12.5px;color:var(--text-heading);">پنل یکجا</strong>
              </div>
            </div>

            <div class="sim-content" id="simContent"></div>

            <!-- In-phone Lead Capture Trap Sheet -->
            <div id="simTrapOverlay" style="display:none;position:absolute;inset:0;background:rgba(15,23,42,0.72);backdrop-filter:blur(4px);z-index:25;align-items:flex-end;justify-content:center;padding:12px;border-radius:30px;">
              <div style="width:100%;background:var(--bg-surface);border-radius:20px;padding:16px 14px;box-shadow:0 18px 40px rgba(0,0,0,0.28);text-align:right;" class="num">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                  <strong id="simTrapTitle" style="font-size:13px;color:var(--text-heading);">پنل واقعی خودتان را بسازید</strong>
                  <button type="button" onclick="closeSimTrap()" style="border:none;background:var(--bg-subtle);color:var(--text-muted);width:24px;height:24px;border-radius:50%;cursor:pointer;font-size:13px;">✕</button>
                </div>
                <p style="font-size:11.5px;color:var(--text-secondary);line-height:1.7;margin-bottom:10px;">
                  شماره موبایل خودتان را بزنید تا همین الان یک پنل واقعی و رایگان برای کسب و کارتان ساخته شود و بتوانید اطلاعات واقعی را ثبت کنید:
                </p>
                <div id="simTrapFormWrap" style="display:grid;gap:8px;">
                  <input id="simTrapPhone" class="sim-input num" type="tel" dir="rtl" placeholder="شماره موبایل (مثلاً ۰۹۱۲۳۴۵۶۷۸۹)" style="text-align:right;" />
                  <button type="button" class="btn btn-gold" style="width:100%;" onclick="submitSimTrap()">ساخت رایگان پنل من ✓</button>
                </div>
                <div id="simTrapSuccess" style="display:none;background:var(--teal-50);border-radius:12px;padding:10px 12px;font-size:11.5px;color:var(--teal-700);line-height:1.7;"></div>
              </div>
            </div>

            <nav class="sim-bottom-nav" aria-label="منوی اپلیکیشن موبایل">
              <button class="sim-nav-btn active" id="navToday" onclick="setSimTab('today')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                <span>پیشخوان</span>
              </button>
              <button class="sim-nav-btn" id="navBook" onclick="setSimTab('book')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>نوبت ها</span>
              </button>
              <button class="sim-nav-btn" id="navStore" onclick="setSimTab('store')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span>فروشگاه</span>
              </button>
              <button class="sim-nav-btn" id="navMoney" onclick="setSimTab('money')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                <span>گزارش مالی</span>
              </button>
            </nav>
          </div>

          <img src="{{ asset('themes/yekja-website/images/okto-holding-phone.webp') }}" alt="اوکتو گوشی پنل یکجا را در دست گرفته است" class="sim-okto-overlay" width="820" height="773" loading="lazy" decoding="async" />
        </div>
      </div>
    </div>
  </section>

  <!-- 6. DARK CAROUSEL: EACH PROFESSION GETS ITS OWN TAILORED ERP -->
  <section class="dark-carousel-band">
    <div class="container carousel-shell">
      <div>
        <h2 class="section-h2" style="color:#FFFFFF;font-size:clamp(20px,2vw,26px);">
          مهم نیست کسب و کارت چیه
          <span style="display:block;font-size:clamp(15px,1.35vw,19px);font-weight:500;color:#CBD5E1;margin-top:8px;white-space:normal;">سیستم اختصاصی شغلت رو می چینیم...</span>
        </h2>
        <p style="margin-top:12px;font-size:14.5px;color:#90A0BE;line-height:1.9;text-align:justify;">
          هر صنفی ابزارها و جریان کاری خودش را دارد. از سالن زیبایی و مطب گرفته تا فروشگاه، کافه، باشگاه و دفتر وکالت؛ یکجا ماژول های دقیق همان شغل را با ظاهر متناسب برایت آماده می کند.
        </p>
        <div class="carousel-arrows">
          <button type="button" class="c-arrow" onclick="nudgeJobs(253)" aria-label="بعدی">→</button>
          <button type="button" class="c-arrow" onclick="nudgeJobs(-253)" aria-label="قبلی">←</button>
        </div>
      </div>

      <div class="carousel-track" id="jobTrack" dir="ltr">
        <div class="carousel-marquee" id="jobMarquee">
          <div class="job-card" dir="rtl" style="background:#FFF5F7;color:#5E1D3B;">
            <div>
              <div class="job-card-head"><span>سالن زیبایی و ناخن</span></div>
              <div class="job-card-sub" style="color:#8F4A68;">نوبت پرسنل، بیعانه، پیامک تولد و فروشگاه</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-beauty-salon.webp') }}" alt="سالن زیبایی" width="610" height="680" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#EFFAF8;color:#0A3D36;">
            <div>
              <div class="job-card-head"><span>مطب و کلینیک</span></div>
              <div class="job-card-sub" style="color:#2E6E65;">تقویم پزشکان، یادآور ۲۴ ساعته و حسابداری</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/01-medical-clinic.webp') }}" alt="مطب و کلینیک" width="289" height="350" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#EEF2FF;color:#1E1B4B;">
            <div>
              <div class="job-card-head"><span>وکالت و مشاوره</span></div>
              <div class="job-card-sub" style="color:#4338CA;">رزرو جلسه رسمی، حق المشاوره و فاکتور آنلاین</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-lawyer-suit.webp') }}" alt="وکالت و مشاوره" width="591" height="680" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#FEF9E7;color:#4A3800;">
            <div>
              <div class="job-card-head"><span>فروشگاه آنلاین</span></div>
              <div class="job-card-sub" style="color:#7A5E14;">ویترین فروش آنلاین، ثبت کد پستی، کارت‌به‌کارت و اتصال سریع درگاه اختصاصی شما</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-shop-merchant.webp') }}" alt="فروشگاه آنلاین" width="649" height="680" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#FDF6EE;color:#5C2D0C;">
            <div>
              <div class="job-card-head"><span>کافه و شیرینی پزی</span></div>
              <div class="job-card-sub" style="color:#8B4D1E;">منوی سفارش آنلاین، باشگاه مشتریان و سکه وفاداری</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-cafe-barista.webp') }}" alt="کافه و شیرینی پزی" width="1024" height="1024" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#ECFDF5;color:#064E3B;">
            <div>
              <div class="job-card-head"><span>باشگاه و مربی ورزشی</span></div>
              <div class="job-card-sub" style="color:#047857;">رزرو سانس کلاسی، تمدید شهریه و فروش مکمل</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-fitness-coach.webp') }}" alt="باشگاه ورزشی" width="1024" height="1024" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#F5F3FF;color:#3B0764;">
            <div>
              <div class="job-card-head"><span>آموزشگاه و مدرس</span></div>
              <div class="job-card-sub" style="color:#6D28D9;">ثبت نام آنلاین دوره، تقویم کلاس و پیگیری اقساط</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-academy-teacher.webp') }}" alt="آموزشگاه و مدرس" width="1024" height="1024" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#EFF6FF;color:#1E3A8A;">
            <div>
              <div class="job-card-head"><span>تعمیرگاه و خدمات فنی</span></div>
              <div class="job-card-sub" style="color:#1D4ED8;">نوبت پذیرش، پیامک آماده شدن کار و فاکتور</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-tech-repair.webp') }}" alt="خدمات فنی و تعمیرگاه" width="1024" height="1024" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#FAF5FF;color:#4C1D95;">
            <div>
              <div class="job-card-head"><span>آتلیه عکاسی و استودیو</span></div>
              <div class="job-card-sub" style="color:#7E22CE;">رزرو تایم عکاسی با بیعانه و تسویه آنلاین</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-photo-studio.webp') }}" alt="آتلیه عکاسی" width="1024" height="1024" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#F0FDFA;color:#134E4A;">
            <div>
              <div class="job-card-head"><span>املاک و دفاتر مهندسی</span></div>
              <div class="job-card-sub" style="color:#0F766E;">تنظیم وقت بازدید، پرونده مشتری و ثبت کمیسیون</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-real-estate.webp') }}" alt="املاک و دفاتر مهندسی" width="1024" height="1024" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#FFF7ED;color:#7C2D12;">
            <div>
              <div class="job-card-head"><span>پت شاپ و دامپزشکی</span></div>
              <div class="job-card-sub" style="color:#C2410C;">نوبت ویزیت و شستشو، فروش غذا و یادآور واکسن</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/okto-pet-vet.webp') }}" alt="پت شاپ و دامپزشکی" width="1024" height="1024" loading="lazy" decoding="async" />
          </div>

          <div class="job-card" dir="rtl" style="background:#F8FAFC;color:#0F2860;">
            <div>
              <div class="job-card-head"><span>مشاغل خانگی و ارسال بسته</span></div>
              <div class="job-card-sub" style="color:#475569;">ثبت سفارش شبانه روزی و ارسال کد رهگیری پیامکی</div>
            </div>
            <img src="{{ asset('themes/yekja-website/images/07-leaning-boxes-wink.webp') }}" alt="ارسال بسته" width="500" height="638" loading="lazy" decoding="async" />
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 8. TELEGRAM-STYLE BOT PLAN ADVISOR -->
  <section id="pricing" class="section-pad" style="background:var(--bg-surface);border-bottom:1px solid var(--border-subtle);">
    <div class="container">
      <div class="sec-head-center">
        <h2 class="section-h2">
          از اینجا شروع کن...
          <span style="display:block;font-size:clamp(16px,1.45vw,20px);font-weight:500;color:var(--text-muted);margin-top:8px;">کدوم پنل مناسب شغلته؟</span>
        </h2>
      </div>

      <div class="tg-bot-shell num">
        <div class="tg-bot-head">
          <div style="display:flex;align-items:center;gap:10px;">
            <img src="{{ asset('themes/yekja-website/images/okto-portrait-master-transparent.webp') }}" alt="اوکتو" style="width:36px;height:36px;object-fit:contain;background:rgba(255,255,255,0.12);border-radius:50%;padding:3px;" width="1024" height="1024" loading="lazy" decoding="async" />
            <strong style="font-size:14px;">مشاور هوشمند یکجا</strong>
          </div>
        </div>
        <div id="tgBotFeed" class="tg-bot-feed"></div>
      </div>
    </div>
  </section>

  <!-- 9. OBJECTION-BUSTING FAQ (2-COLUMN SPLIT LAYOUT) -->
  <section id="faq" class="section-pad" style="padding:52px 0;">
    <div class="container faq-split">
      <div>
        <h2 class="section-h2">سوالات پرتکرار</h2>
        <p style="margin-top:10px;font-size:14.5px;color:var(--text-secondary);line-height:1.85;">
          چند سوالی که معمولاً قبل از شروع میپرسند
        </p>
        <div style="margin-top:20px;">
          <a href="tel:02191015678" class="btn btn-ghost btn-sm num">تماس با پشتیبانی: ۰۲۱-۹۱۰۱۵۶۷۸</a>
        </div>
      </div>

      <div class="faq-list">
        <div class="faq-item">
          <button type="button" class="faq-q" onclick="toggleFaq(this)">دریافت آنلاین بیعانه نوبت و اتصال درگاه فروشگاه در یکجا چطور کار می‌کند؟</button>
          <div class="faq-panel"><div class="faq-panel-inner"><div class="faq-a">در پلن رایگان می‌توانید بلافاصله با پرداخت حضوری و کارت‌به‌کارت (آپلود فیش) شروع کنید. برای نوبت‌دهی و خدمات در پلن‌های پولی روی زیرآدرس یکجا، پس از احراز هویت سریع آنلاین می‌توانید درگاه تسهیم رسمی یکجا را فعال کنید. برای فروشگاه کالای فیزیکی و دامنه‌های اختصاصی نیز می‌توانید به سادگی درگاه و اینماد اختصاصی خود را متصل کنید یا از کارت‌به‌کارت و پرداخت در محل استفاده نمایید.</div></div></div>
        </div>
        <div class="faq-item">
          <button type="button" class="faq-q" onclick="toggleFaq(this)">پول بیعانه مشتری دقیقاً چطور و کی به حساب من واریز می‌شود؟</button>
          <div class="faq-panel"><div class="faq-panel-inner"><div class="faq-a">در تراکنش‌های بیعانه نوبت از طریق درگاه تسهیم یکجا، وجه به‌صورت امانی نزد پرداخت‌یار رسمی شاپرک نگهداری شده و ۲۴ ساعت پس از تاریخ و ساعت انجام نوبت (در صورت عدم لغو یا ثبت شکایت) در سیکل پایا مستقیماً به شماره شبای احرازشده شما واریز می‌شود.</div></div></div>
        </div>
        <div class="faq-item">
          <button type="button" class="faq-q" onclick="toggleFaq(this)">اگر مشتری نوبت گرفت و نیامد، تکلیف بیعانه چه می شود؟</button>
          <div class="faq-panel"><div class="faq-panel-inner"><div class="faq-a">قانون کنسلی کاملاً دست شماست؛ می توانید تعیین کنید مثلاً تا ۲۴ ساعت قبل امکان جابجایی ساعت وجود داشته باشد و بعد از آن در صورت نیامدن، بیعانه بابت جبران سوخت وقت شما ضبط شود.</div></div></div>
        </div>
        <div class="faq-item">
          <button type="button" class="faq-q" onclick="toggleFaq(this)">آیا مشتریان من برای رزرو یا خرید باید اپلیکیشن نصب کنند؟</button>
          <div class="faq-panel"><div class="faq-panel-inner"><div class="faq-a">ابداً؛ صفحه شما روی مرورگر هر گوشی در ۲ ثانیه باز می شود. فقط کافی است لینک را در بیو اینستاگرام، استوری یا گوگل مپ بگذارید.</div></div></div>
        </div>
        <div class="faq-item">
          <button type="button" class="faq-q" onclick="toggleFaq(this)">من کار با کامپیوتر بلد نیستم؛ با گوشی هم راحت است؟</button>
          <div class="faq-panel"><div class="faq-panel-inner"><div class="faq-a">بله؛ محیط پنل به سادگی پیام رسان هایی مثل واتساپ و تلگرام است. ضمن اینکه اگر وقت نداشتید، تیم پشتیبانی ما در ۱۵ دقیقه رایگان کل خدمات و قیمت ها را برایتان می چیند.</div></div></div>
        </div>
        <div class="faq-item">
          <button type="button" class="faq-q" onclick="toggleFaq(this)">صفحه من توی گوگل هم پیدا می شود؟</button>
          <div class="faq-panel"><div class="faq-panel-inner"><div class="faq-a">بله؛ ساختار تمام صفحات بر اساس اصول سئوی گوگل ساخته می شود و در پلن حرفه ای سالانه و ۶ ماهه، یک دامنه اختصاصی .ir به نام برند خودتان رایگان ثبت می کنیم.</div></div></div>
        </div>
      </div>
    </div>
  </section>
@endsection

@push('scripts')
  <script src="{{ asset('themes/yekja-website/js/plan-advisor.js') }}"></script>
  <script src="{{ asset('themes/yekja-website/js/simulator.js') }}"></script>
  <script src="{{ asset('themes/yekja-website/js/modules-showcase.js') }}"></script>
  <script src="{{ asset('themes/yekja-website/js/ui-interactions.js') }}"></script>
@endpush
