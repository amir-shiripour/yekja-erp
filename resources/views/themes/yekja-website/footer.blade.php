<footer id="contact" class="yk-footer">
  <div class="container">
    <div class="yk-footer-top">
      <div style="flex:1;min-width:280px;">
        <div class="brand-lockup" style="margin-bottom:10px;">
          <img src="{{ asset('themes/yekja-website/images/icon-512x512.webp') }}" alt="یکجا" width="36" height="36" loading="lazy" decoding="async" />
          <div class="brand-lockup-text">
            <span class="fa-name" style="color:#FFFFFF;">یکجا</span>
            <span class="en-name" style="color:#F0BB09;">YEKJA.APP</span>
          </div>
        </div>
        <div id="ykSeoBox" class="yk-seo-box">
          <div class="yk-seo-text">
            پلتفرم <strong>یکجا (Yekja)</strong> یک سیستم مدیریت کسب‌وکار اشتراکی (Cloud ERP) است که برای حذف هزینه‌های سنگین طراحی سایت اختصاصی و سردرگمی استفاده از چندین نرم‌افزار پراکنده ساخته شده است. اگر صاحب یک کسب‌وکار خدماتی یا فروشگاهی هستید — از سالن زیبایی، آرایشگاه، مطب و کلینیک گرفته تا آنلاین‌شاپ اینستاگرامی، دفتر وکالت، مشاور املاک، آموزشگاه یا آتلیه — در یکجا می‌توانید در کمتر از ۵ دقیقه صفحه اختصاصی خود را بسازید و دقیقاً همان ماژول‌هایی را فعال کنید که به آن‌ها نیاز دارید. در یکجا می‌توانید صرفاً یک لندینگ‌پیج سئوشده و لینک بیو اینستاگرام داشته باشید، یا سامانه نوبت‌دهی آنلاین با دریافت بیعانه امن و پیامک یادآور خودکار را فعال کنید، یا فروشگاه اینترنتی با کارت‌به‌کارت و اتصال سریع درگاه و اینماد اختصاصی خودتان راه‌اندازی نمایید و همه را در کنار حسابداری ساده دخل و خرج و باشگاه مشتریان پیامکی در یک پنل یکپارچه مدیریت کنید. در پلن رایگان همیشگی یکجا می‌توانید تا ۲۰ نوبت در ماه و ۳ محصول را با پرداخت حضوری و کارت‌به‌کارت کاملاً رایگان مدیریت کنید. در پلن‌های پولی نوبت‌دهی روی زیرآدرس یکجا، پس از احراز هویت سریع آنلاین، درگاه تسهیم رسمی یکجا برای دریافت آنلاین بیعانه فعال شده و مبلغ ۲۴ ساعت پس از انجام نوبت به شماره شبای احرازشده شما تسویه می‌شود. یکجا همچنین با توسعه موتور جستجوی مشاغل شهری کمک می‌کند مشتریان جدید در شهر خودتان با مشاهده امتیازها و نمونه‌کارها، شما را پیدا کرده و به‌صورت آنلاین رزرو یا خرید کنند.
          </div>
          <button type="button" id="ykSeoToggle" class="yk-seo-toggle" onclick="toggleFooterSeo()">مشاهده بیشتر ⌄</button>
        </div>
      </div>
      <div style="display:flex;align-items:center;">
        <a href="{{ url('/') }}#signup" class="btn btn-gold">شروع رایگان</a>
      </div>
    </div>

    <div class="yk-footer-grid">
      <div>
        <div class="yk-footer-col-title">امکانات یکجا</div>
        <ul class="yk-footer-list">
          <li><a href="{{ url('/features') }}#booking">نوبت‌دهی آنلاین و بیعانه امن</a></li>
          <li><a href="{{ url('/features') }}#store">فروشگاه‌ساز و سبد خرید آنلاین</a></li>
          <li><a href="{{ url('/features') }}#accounting">سیستم حسابداری ساده</a></li>
          <li><a href="{{ url('/features') }}#crm">باشگاه مشتریان و پیامک LBS</a></li>
        </ul>
      </div>

      <div>
        <div class="yk-footer-col-title">دسترسی سریع</div>
        <ul class="yk-footer-list">
          <li><a href="{{ url('/') }}">صفحه اصلی</a></li>
          <li><a href="{{ url('/pricing') }}">تعرفه ها و مقایسه پلن ها</a></li>
          <li><a href="{{ url('/guide') }}">راهنمای استفاده</a></li>
          <li><a href="{{ url('/blog') }}">وبلاگ</a></li>
          <li><a href="{{ url('/about') }}">درباره ما</a></li>
          <li><a href="{{ url('/terms') }}">قوانین و مقررات</a></li>
        </ul>
      </div>

      <div>
        <div class="yk-footer-col-title">پشتیبانی و ارتباط با ما</div>
        <div style="display:grid;gap:6px;">
          <a href="tel:02191015678" class="num" style="font-size:16px;font-weight:800;color:#FFFFFF;">۰۲۱-۹۱۰۱۵۶۷۸</a>
          <span style="font-size:12px;color:#94A3B8;">پاسخگویی شنبه تا پنجشنبه، ۹ تا ۲۱</span>
          <a href="{{ url('/contact') }}" style="font-size:12.5px;color:var(--gold-400);margin-top:2px;">صفحه تماس با ما و ثبت تیکت ←</a>
          <div class="yk-social-row">
            <a href="https://instagram.com/yekja.app" target="_blank" rel="noopener" class="yk-social-btn" aria-label="اینستاگرام یکجا">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
            </a>
            <a href="https://t.me/yekja_app" target="_blank" rel="noopener" class="yk-social-btn" aria-label="تلگرام یکجا">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            </a>
            <a href="tel:02191015678" class="yk-social-btn" aria-label="تماس با پشتیبانی">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </a>
          </div>
        </div>
      </div>

      <div>
        <div class="yk-footer-col-title">نماد اعتماد الکترونیک</div>
        <div class="yk-enamad-wrap">
          <a referrerpolicy="origin" target="_blank" href="https://trustseal.enamad.ir/?id=8588364&Code=zqkZId2ZFv03YFoanALLpEcgCAUvqpve"><img referrerpolicy="origin" src="https://trustseal.enamad.ir/logo.aspx?id=8588364&Code=zqkZId2ZFv03YFoanALLpEcgCAUvqpve" alt="نماد اعتماد الکترونیک یکجا" style="cursor:pointer" code="zqkZId2ZFv03YFoanALLpEcgCAUvqpve"></a>
        </div>
      </div>
    </div>

    <div class="yk-footer-bottom">
      <span style="color:#CBD5E1;">کلیه حقوق مادی و معنوی این وب سایت متعلق به سامانه نرم افزاری یکجا میباشد.</span>
      <a href="https://vardi.ir" target="_blank" rel="noopener" style="color:#CBD5E1;font-weight:600;">طراحی شده با ❤️ در آژانس خلاقیت وردی</a>
    </div>
  </div>
</footer>

<div class="mobile-sticky-bar">
  <div style="font-size:12px;"><strong style="display:block;color:var(--text-heading);">۲۰ نوبت اول رایگان</strong><span style="color:var(--text-muted);">سایت، فروش، حسابداری و نوبت</span></div>
  <a href="{{ url('/') }}#signup" class="btn btn-gold btn-sm">ساخت رایگان صفحه</a>
</div>

<script>
  window.toggleFooterSeo = function () {
    const box = document.getElementById('ykSeoBox');
    const btn = document.getElementById('ykSeoToggle');
    if (!box || !btn) return;
    const expanded = box.classList.toggle('expanded');
    btn.textContent = expanded ? 'بستن متن ⌃' : 'مشاهده بیشتر ⌄';
  };
</script>
