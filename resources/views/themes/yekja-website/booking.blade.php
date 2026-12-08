@extends('themes.yekja-website.layout')

@section('title', 'مشاهده دمو صفحه رزرو آنلاین مشتری | یکجا')

@section('meta')
  <meta name="description" content="تجربه واقعی مشتری شما هنگام رزرو آنلاین نوبت و پرداخت بیعانه امن در ۳۰ ثانیه بدون نیاز به نصب هیچ اپلیکیشنی در سامانه یکجا." />
  <link rel="canonical" href="https://yekja.app/demo-booking" />
  <meta name="robots" content="noindex, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="مشاهده دمو صفحه رزرو آنلاین مشتری | یکجا" />
  <meta property="og:description" content="نمونه زنده صفحه رزرو نوبت آنلاین با بیعانه امن در یکجا." />
  <meta property="og:url" content="https://yekja.app/demo-booking" />
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
  <style>
    .demo-split { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: start; }
    @media (max-width: 940px) { .demo-split { grid-template-columns: 1fr; } }
    .booking-device { background: var(--bg-surface); border: 1px solid var(--border-strong); border-radius: 24px; overflow: hidden; box-shadow: var(--shadow-lg); max-width: 440px; width: 100%; margin: 0 auto; }
    .booking-top { background: linear-gradient(145deg, #070D1F 0%, #0F2860 100%); color: #FFFFFF; padding: 18px 20px; display: flex; align-items: center; justify-content: space-between; }
    .svc-row { border: 1px solid var(--border-subtle); background: var(--bg-subtle); border-radius: 14px; padding: 12px 14px; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .svc-row.active { background: var(--bg-surface); border-color: var(--navy-800); box-shadow: 0 0 0 1.5px var(--navy-800); }
    [data-theme="dark"] .svc-row.active { border-color: var(--gold-500); box-shadow: 0 0 0 1.5px var(--gold-500); }
    .days-row, .times-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    @media (max-width: 420px) { .days-row, .times-row { grid-template-columns: repeat(2, 1fr); } }
    .day-pill { border: 1px solid var(--border-subtle); background: var(--bg-surface); border-radius: 10px; padding: 8px 4px; text-align: center; font-size: 12px; cursor: pointer; }
    .day-pill strong { display: block; font-size: 13px; color: var(--text-heading); }
    .day-pill span { font-size: 11px; color: var(--text-muted); }
    .day-pill.active { background: var(--navy-800); border-color: var(--navy-800); }
    .day-pill.active strong, .day-pill.active span { color: #FFFFFF; }
    .time-pill { padding: 9px 4px; border-radius: 10px; border: 1px solid var(--border-strong); background: var(--bg-surface); color: var(--text-primary); font-weight: 700; font-size: 13px; cursor: pointer; }
    .time-pill.active { background: var(--teal-700); color: #FFFFFF; border-color: var(--teal-700); }
    .state-tabs { display: flex; flex-wrap: wrap; gap: 20px; border-bottom: 1px solid var(--border-subtle); margin-bottom: 24px; }
    .s-tab { background: transparent; border: none; border-bottom: 2px solid transparent; padding: 10px 2px; font-size: 14px; font-weight: 700; color: var(--text-muted); cursor: pointer; margin-bottom: -1px; }
    .s-tab.active { color: var(--text-heading); border-bottom-color: var(--gold-500); }
    .state-canvas { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 22px; padding: 34px 24px; text-align: center; }
  </style>
@endpush

@section('content')
  <section class="section-pad">
    <div class="container">
      <div style="margin-bottom:34px;">
        <div class="eyebrow">نمایش زنده برای مشتری</div>
        <h1 class="hero-h1" style="margin-top:12px;">مشتری در ۳۰ ثانیه آنلاین نوبت می‌گیرد</h1>
      </div>

      <div class="demo-split">
        <div class="booking-device">
          <div class="booking-top">
            <div style="display:flex;align-items:center;gap:10px;">
              <img src="{{ asset('themes/yekja-website/images/okto-instagram-profile-1080x1080.webp') }}" width="40" height="40" style="border-radius:11px;border:1.5px solid #F0BB09;" alt="سالن ماهرخ" loading="lazy" decoding="async" />
              <div>
                <strong style="display:block;font-size:15px;">سالن زیبایی ماهرخ</strong>
                <span style="font-size:11.5px;color:#94DED2;">سعادت آباد</span>
              </div>
            </div>
            <span class="mono" style="font-size:10px;color:#F0BB09;">/b/mahrokh</span>
          </div>

          <div style="padding:18px;display:grid;gap:16px;">
            <div>
              <div style="font-size:12px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">۱. چه کاری می خواهید؟</div>
              <div style="display:grid;gap:8px;">
                <div class="svc-row active" onclick="pickSvc(this, 'رنگ و لایت', '۲۵۰,۰۰۰')">
                  <div><strong style="display:block;font-size:13.5px;color:var(--text-heading);">رنگ و لایت</strong><span style="font-size:11.5px;color:var(--text-muted);">۹۰ دقیقه • سارا</span></div>
                  <span class="tag-teal num">بیعانه ۲۵۰ ت</span>
                </div>
                <div class="svc-row" onclick="pickSvc(this, 'کاشت ناخن', '۱۵۰,۰۰۰')">
                  <div><strong style="display:block;font-size:13.5px;color:var(--text-heading);">کاشت ناخن</strong><span style="font-size:11.5px;color:var(--text-muted);">۶۰ دقیقه • مریم</span></div>
                  <span class="tag-teal num">بیعانه ۱۵۰ ت</span>
                </div>
              </div>
            </div>

            <div>
              <div style="font-size:12px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">۲. کی می آیید؟</div>
              <div class="days-row num" style="margin-bottom:10px;">
                <button class="day-pill active" onclick="pickDay(this, 'چهارشنبه ۱۴ آذر')"><span>چهارشنبه</span><strong>۱۴ آذر</strong></button>
                <button class="day-pill" onclick="pickDay(this, 'پنجشنبه ۱۵ آذر')"><span>پنجشنبه</span><strong>۱۵ آذر</strong></button>
                <button class="day-pill" onclick="pickDay(this, 'شنبه ۱۷ آذر')"><span>شنبه</span><strong>۱۷ آذر</strong></button>
                <button class="day-pill" onclick="pickDay(this, 'یکشنبه ۱۸ آذر')"><span>یکشنبه</span><strong>۱۸ آذر</strong></button>
              </div>
              <div class="times-row num">
                <button class="time-pill" onclick="pickTime(this)">۱۰:۳۰</button>
                <button class="time-pill active" onclick="pickTime(this)">۱۲:۰۰</button>
                <button class="time-pill" onclick="pickTime(this)">۱۵:۳۰</button>
                <button class="time-pill" onclick="pickTime(this)">۱۷:۰۰</button>
              </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-radius:12px;background:var(--bg-subtle);">
              <div>
                <div style="font-size:11.5px;color:var(--text-muted);">مبلغ بیعانه:</div>
                <strong id="summaryText" style="font-size:12px;color:var(--text-heading);">رنگ و لایت • چهارشنبه ۱۴ آذر، ۱۲:۰۰</strong>
              </div>
              <strong id="summaryAmt" class="num" style="font-size:18px;color:var(--text-heading);">۲۵۰,۰۰۰ ت</strong>
            </div>

            <button class="btn btn-gold btn-lg" style="width:100%;" onclick="setSystemState('success')">پرداخت بیعانه و ثبت نوبت</button>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:8px;border-top:1px solid var(--border-subtle);font-size:11px;color:var(--text-muted);">
              <span>🛡️ مبلغ بیعانه تا ۲۴ ساعت پس از زمان نوبت در امانت می‌ماند.</span>
              <button type="button" onclick="alert('فرم گزارش تخلف این صفحه برای بررسی تیم حقوقی یکجا باز می‌شود.')" style="background:none;border:none;color:#DC2626;font-family:inherit;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap;">گزارش تخلف</button>
            </div>
          </div>
        </div>

        <div>
          <div class="state-tabs" role="tablist">
            <button class="s-tab active" id="stSuccess" onclick="setSystemState('success')">نوبت ثبت شد</button>
            <button class="s-tab" id="stLoading" onclick="setSystemState('loading')">در حال جستجو</button>
            <button class="s-tab" id="stError" onclick="setSystemState('error')">صفحه پیدا نشد / خطا</button>
          </div>

          <div class="state-canvas dot-backdrop">
            <img id="statePose" src="{{ asset('themes/yekja-website/images/04-celebrating-success.webp') }}" alt="اوکتو" class="okto-cutout okto-celebrate" style="width:200px;margin:0 auto 10px;" width="339" height="334" loading="lazy" decoding="async" />
            <div class="okto-floor-shadow" style="width:120px;margin:0 auto 16px;"></div>
            <span id="stateTag" class="tag-teal">پرداخت موفق</span>
            <h2 id="stateHeading" class="section-h2" style="margin-top:10px;font-size:23px;">نوبت شما ثبت شد</h2>
            <p id="stateBody" style="margin-top:8px;font-size:14px;color:var(--text-secondary);">کد پیگیری YKJ-94821 و آدرس سالن برایتان پیامک شد.</p>
            <div style="margin-top:20px;display:flex;flex-wrap:wrap;justify-content:center;gap:10px;">
              <button class="btn btn-gold" id="stateAction">ذخیره در تقویم گوشی</button>
              <a href="{{ url('/') }}" class="btn btn-ghost">برگشت به خانه</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <script>
    let svcName = 'رنگ و لایت';
    let dayName = 'چهارشنبه ۱۴ آذر';
    let timeSlot = '۱۲:۰۰';
    function refreshSummary() { document.getElementById('summaryText').textContent = svcName + ' • ' + dayName + '، ' + timeSlot; }
    function pickSvc(el, name, amt) {
      document.querySelectorAll('.svc-row').forEach(function (r) { r.classList.remove('active'); });
      el.classList.add('active');
      svcName = name;
      document.getElementById('summaryAmt').textContent = amt + ' ت';
      refreshSummary();
    }
    function pickDay(el, d) {
      document.querySelectorAll('.day-pill').forEach(function (p) { p.classList.remove('active'); });
      el.classList.add('active');
      dayName = d;
      refreshSummary();
    }
    function pickTime(el) {
      document.querySelectorAll('.time-pill').forEach(function (t) { t.classList.remove('active'); });
      el.classList.add('active');
      timeSlot = el.textContent;
      refreshSummary();
    }
    const sysStates = {
      success: { img: '{{ asset('themes/yekja-website/images/04-celebrating-success.webp') }}', cls: 'okto-cutout okto-celebrate', tag: 'پرداخت موفق', heading: 'نوبت شما ثبت شد', body: 'کد پیگیری YKJ-94821 و آدرس سالن برایتان پیامک شد.', btn: 'ذخیره در تقویم گوشی', tabId: 'stSuccess' },
      loading: { img: '{{ asset('themes/yekja-website/images/05-thinking-loading.webp') }}', cls: 'okto-cutout okto-float', tag: 'در حال بررسی', heading: 'داریم ساعت های خالی را می گردیم...', body: 'اگر این روز پر بود، روز دیگری را انتخاب کنید.', btn: 'بررسی دوباره', tabId: 'stLoading' },
      error: { img: '{{ asset('themes/yekja-website/images/06-oops-error-404.webp') }}', cls: 'okto-cutout okto-float', tag: 'خطای ۴۰۴', heading: 'این صفحه پیدا نشد یا پرداخت انجام نشد', body: 'اگر پولی از حسابتان کم شده باشد خودکار برمی گردد.', btn: 'تلاش دوباره', tabId: 'stError' }
    };
    function setSystemState(key) {
      const s = sysStates[key];
      const img = document.getElementById('statePose');
      img.src = s.img;
      img.className = s.cls;
      document.getElementById('stateTag').textContent = s.tag;
      document.getElementById('stateHeading').textContent = s.heading;
      document.getElementById('stateBody').textContent = s.body;
      document.getElementById('stateAction').textContent = s.btn;
      document.querySelectorAll('.s-tab').forEach(function (b) { b.classList.remove('active'); });
      document.getElementById(s.tabId).classList.add('active');
    }
  </script>
  
@endsection
