// INTERACTIVE PILL-TAB MODULE SHOWCASE (UNIQUE LAYOUT PER TAB, ZERO JARGON TAGS)
let activePreset = 'beauty';
let overviewStep = 1;
const jobPresets = {
  beauty: { label: 'سالن زیبایی', booking: true, store: false, accounting: true, crm: true },
  shop: { label: 'فروشگاه آنلاین', booking: false, store: true, accounting: true, crm: true },
  clinic: { label: 'مطب و کلینیک', booking: true, store: false, accounting: true, crm: true },
  legal: { label: 'وکالت و مشاوره', booking: true, store: false, accounting: true, crm: false },
  academy: { label: 'آموزشگاه و مدرس', booking: true, store: true, accounting: true, crm: true },
  service: { label: 'خدمات فنی و تعمیرات', booking: true, store: false, accounting: true, crm: true },
  fitness: { label: 'باشگاه و مربی ورزشی', booking: true, store: true, accounting: true, crm: true },
  other: { label: 'سایر مشاغل', booking: true, store: true, accounting: true, crm: true }
};

function applyJobPreset(presetKey) {
  activePreset = presetKey;
  overviewStep = 2;
  setModuleTab('overview');
}

function resetOverviewStep() {
  overviewStep = 1;
  setModuleTab('overview');
}

function renderOverviewHtml() {
  const p = jobPresets[activePreset] || jobPresets.beauty;
  const boxHtml = overviewStep === 1
    ? (
      '<div class="mod-preview-box">' +
        '<div style="font-size:14px;font-weight:800;color:var(--text-heading);">۱. شغلتان چیست؟ انتخاب کنید:</div>' +
        '<div class="mod-presets">' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'beauty\')">💅 سالن زیبایی</button>' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'shop\')">🛍️ فروشگاه آنلاین</button>' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'clinic\')">🩺 مطب و کلینیک</button>' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'legal\')">⚖️ وکالت و مشاوره</button>' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'academy\')">🎓 آموزشگاه و مدرس</button>' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'service\')">🛠️ خدمات فنی</button>' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'fitness\')">🏋️ باشگاه ورزشی</button>' +
          '<button class="mod-preset-btn" onclick="applyJobPreset(\'other\')">✨ سایر مشاغل</button>' +
        '</div>' +
      '</div>'
    )
    : (
      '<div class="mod-preview-box">' +
        '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">' +
          '<div style="font-size:13px;font-weight:800;color:var(--text-heading);">۲. ابزارهای پیشنهادی برای «' + p.label + '»:</div>' +
          '<button class="mod-step-back" onclick="resetOverviewStep()">تغییر شغل ←</button>' +
        '</div>' +
        '<div class="mod-switch-list num">' +
          '<div class="mod-switch-row ' + (p.booking ? '' : 'off') + '" onclick="this.classList.toggle(\'off\')">' +
            '<div><strong>📅 نوبت‌دهی</strong><span>تقویم و بیعانه</span></div>' +
            '<div class="mod-toggle" aria-label="تغییر وضعیت"></div>' +
          '</div>' +
          '<div class="mod-switch-row ' + (p.store ? '' : 'off') + '" onclick="this.classList.toggle(\'off\')">' +
            '<div><strong>🛍️ فروشگاه آنلاین</strong><span>سبد خرید و آدرس</span></div>' +
            '<div class="mod-toggle" aria-label="تغییر وضعیت"></div>' +
          '</div>' +
          '<div class="mod-switch-row ' + (p.accounting ? '' : 'off') + '" onclick="this.classList.toggle(\'off\')">' +
            '<div><strong>💰 حسابداری</strong><span>دخل و خرج روزانه</span></div>' +
            '<div class="mod-toggle" aria-label="تغییر وضعیت"></div>' +
          '</div>' +
          '<div class="mod-switch-row ' + (p.crm ? '' : 'off') + '" onclick="this.classList.toggle(\'off\')">' +
            '<div><strong>💬 باشگاه مشتریان</strong><span>پیامک و یادآور</span></div>' +
            '<div class="mod-toggle" aria-label="تغییر وضعیت"></div>' +
          '</div>' +
        '</div>' +
        '<a href="#signup" class="btn btn-gold" style="width:100%;margin-top:4px;">شروع رایگان با همین تنظیمات</a>' +
      '</div>'
    );

  return (
    '<div>' +
      '<h3 class="section-h2" style="font-size:clamp(21px,2.1vw,28px);">بر اساس نیاز کسب‌وکارتان، ابزارهای پنل را می‌چینیم</h3>' +
      '<p style="margin-top:12px;font-size:15px;color:var(--text-secondary);line-height:1.9;text-align:justify;">' +
        'لازم نیست هزینه ابزارهای اضافه بدهید یا با یک پنل شلوغ کلنجار بروید. همان اول انتخاب می‌کنید شغلتان چیست تا فقط ابزارهای خودتان روشن بماند و بقیه مخفی شوند. تمام بخش‌ها در نسخه رایگان هم با سقف اولیه فعال هستند.' +
      '</p>' +
    '</div>' +
    boxHtml
  );
}

const moduleRenderers = {
  overview: renderOverviewHtml,
  booking: function () {
    return (
      '<div class="mod-preview-box num">' +
        '<div class="mod-excel-head">' +
          '<strong style="font-size:13.5px;color:var(--text-heading);">📅 لیست نوبت های امروز (چهارشنبه ۱۴ آذر)</strong>' +
          '<span class="tag-teal">۵ نوبت ثبت شده</span>' +
        '</div>' +
        '<div class="mod-excel-wrap">' +
          '<table class="mod-excel-table">' +
            '<thead>' +
              '<tr>' +
                '<th>ساعت</th>' +
                '<th>مشتری</th>' +
                '<th>خدمت</th>' +
                '<th>بیعانه</th>' +
                '<th>وضعیت</th>' +
              '</tr>' +
            '</thead>' +
            '<tbody>' +
              '<tr>' +
                '<td><strong>۱۰:۳۰</strong></td>' +
                '<td>سحر احمدی</td>' +
                '<td>کاشت ناخن</td>' +
                '<td>۱۵۰,۰۰۰ ت</td>' +
                '<td><span class="tag-teal" style="font-size:10.5px;">پرداخت شد ✓</span></td>' +
              '</tr>' +
              '<tr>' +
                '<td><strong>۱۲:۰۰</strong></td>' +
                '<td>نگار کریمی</td>' +
                '<td>رنگ و لایت</td>' +
                '<td>۲۵۰,۰۰۰ ت</td>' +
                '<td><span class="tag-teal" style="font-size:10.5px;">پرداخت شد ✓</span></td>' +
              '</tr>' +
              '<tr>' +
                '<td><strong>۱۴:۳۰</strong></td>' +
                '<td>مریم حسینی</td>' +
                '<td>اکستنشن مژه</td>' +
                '<td>۲۰۰,۰۰۰ ت</td>' +
                '<td><span class="tag-gold" style="font-size:10.5px;">منتظر پرداخت</span></td>' +
              '</tr>' +
              '<tr>' +
                '<td><strong>۱۵:۳۰</strong></td>' +
                '<td>الهام موسوی</td>' +
                '<td>میکاپ</td>' +
                '<td>۲۰۰,۰۰۰ ت</td>' +
                '<td><span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;background:var(--status-danger-bg);color:var(--status-danger-text);">انصراف داده</span></td>' +
              '</tr>' +
              '<tr>' +
                '<td><strong>۱۷:۰۰</strong></td>' +
                '<td>زهرا رضایی</td>' +
                '<td>اصلاح و ابرو</td>' +
                '<td>۱۰۰,۰۰۰ ت</td>' +
                '<td><span class="tag-teal" style="font-size:10.5px;">پرداخت شد ✓</span></td>' +
              '</tr>' +
            '</tbody>' +
          '</table>' +
        '</div>' +
      '</div>' +
      '<div>' +
        '<h3 class="section-h2" style="font-size:clamp(21px,2.1vw,28px);">مشتری خودش وقت می گیرد و بیعانه می دهد</h3>' +
        '<p style="margin-top:10px;font-size:14.5px;color:var(--text-secondary);line-height:1.85;">بدون پاسخ به دایرکت و تلفن، تمام نوبت های شما و همکارانتان منظم و قطعی ثبت می شوند:</p>' +
        '<div class="mod-steps-mini num">' +
          '<div class="mod-step-mini"><span class="mod-step-num">۱</span><div><strong>انتخاب خدمت و همکار:</strong> مشتری تقویم آزاد هر فرد را جداگانه می بیند.</div></div>' +
          '<div class="mod-step-mini"><span class="mod-step-num">۲</span><div><strong>پرداخت بیعانه آنلاین:</strong> تا بیعانه ندهد، ساعت برایش بسته نمی شود.</div></div>' +
          '<div class="mod-step-mini"><span class="mod-step-num">۳</span><div><strong>پیامک یادآور ۲۴ ساعته:</strong> یک روز قبل آدرس و ساعت برایش پیامک می شود.</div></div>' +
        '</div>' +
        '<div style="margin-top:22px;"><a href="/demo-booking" class="btn btn-gold">دیدن صفحه رزرو مشتری</a></div>' +
      '</div>'
    );
  },
  store: function () {
    return (
      '<div>' +
        '<h3 class="section-h2" style="font-size:clamp(21px,2.1vw,28px);">بدون هزینه طراح سایت، فروشگاه آنلاین خودتان را راه بیندازید</h3>' +
        '<p style="margin-top:12px;font-size:15px;color:var(--text-secondary);line-height:1.9;">در کنار نوبت‌دهی و حسابداری، ویترین آنلاین اختصاصی خودتان را در چند دقیقه بسازید. سفارش‌های مشتریان را شبانه‌روزی با کارت‌به‌کارت (آپلود فیش)، پرداخت در محل یا اتصال سریع درگاه و اینماد اختصاصی خودتان ثبت کنید و با مدیریت خودکار موجودی، دریافت آدرس و کد پستی دقیق، مثل یک برند حرفه‌ای بفروشید.</p>' +
        '<div style="margin-top:24px;"><a href="#signup" class="btn btn-gold">ساخت فروشگاه رایگان</a></div>' +
      '</div>' +
      '<div class="mod-preview-box num">' +
        '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">' +
          '<strong style="font-size:13.5px;color:var(--text-heading);">🛍️ نمای فروشگاه و سفارش های زنده</strong>' +
          '<span class="tag-teal" style="display:inline-flex;align-items:center;gap:6px;"><span style="width:7px;height:7px;border-radius:50%;background:var(--teal-700);display:inline-block;"></span>فروش زنده فعال</span>' +
        '</div>' +
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">' +
          '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:14px;padding:12px;">' +
            '<strong style="display:block;font-size:13px;color:var(--text-heading);">سرم مراقبت پوست</strong>' +
            '<span style="display:block;font-size:12px;color:var(--teal-700);font-weight:800;margin-top:4px;">۹۸۰,۰۰۰ تومان</span>' +
          '</div>' +
          '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:14px;padding:12px;">' +
            '<strong style="display:block;font-size:13px;color:var(--text-heading);">پکیج ماسک مو</strong>' +
            '<span style="display:block;font-size:12px;color:var(--teal-700);font-weight:800;margin-top:4px;">۶۴۰,۰۰۰ تومان</span>' +
          '</div>' +
        '</div>' +
        '<div id="liveStoreFeed" style="display:grid;gap:8px;">' +
          '<div style="background:var(--teal-50);border-radius:12px;padding:10px 13px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
            '<div><strong style="color:var(--text-heading);">سفارش #۴۸۲۱ • تهران</strong><span style="display:block;font-size:11px;color:var(--text-muted);">سرم مراقبت پوست • کد پستی تایید شد</span></div>' +
            '<strong style="color:var(--teal-700);">+ ۹۸۰,۰۰۰ ت ✓</strong>' +
          '</div>' +
          '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:12px;padding:10px 13px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
            '<div><strong style="color:var(--text-heading);">سفارش #۴۸۲۰ • شیراز</strong><span style="display:block;font-size:11px;color:var(--text-muted);">پکیج ماسک مو • شاپرک</span></div>' +
            '<strong style="color:var(--teal-700);">+ ۶۴۰,۰۰۰ ت ✓</strong>' +
          '</div>' +
        '</div>' +
      '</div>'
    );
  },
  accounting: function () {
    return (
      '<div class="mod-preview-box num">' +
        '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">' +
          '<strong style="font-size:13.5px;color:var(--text-heading);">📊 سیستم حسابداری</strong>' +
          '<div style="display:inline-flex;background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:999px;padding:3px;gap:2px;">' +
            '<button type="button" class="acc-subtab active" onclick="switchAccView(\'income\', this)" style="border:none;border-radius:999px;padding:4px 12px;font-size:11.5px;font-weight:700;cursor:pointer;font-family:inherit;background:var(--navy-900);color:#fff;">درآمد</button>' +
            '<button type="button" class="acc-subtab" onclick="switchAccView(\'expense\', this)" style="border:none;border-radius:999px;padding:4px 12px;font-size:11.5px;font-weight:700;cursor:pointer;font-family:inherit;background:transparent;color:var(--text-secondary);">هزینه</button>' +
            '<button type="button" class="acc-subtab" onclick="switchAccView(\'report\', this)" style="border:none;border-radius:999px;padding:4px 12px;font-size:11.5px;font-weight:700;cursor:pointer;font-family:inherit;background:transparent;color:var(--text-secondary);">گزارش</button>' +
          '</div>' +
        '</div>' +
        '<div id="accMiniBody">' + renderAccView('income') + '</div>' +
      '</div>' +
      '<div>' +
        '<h3 class="section-h2" style="font-size:clamp(21px,2.1vw,28px);">همیشه اینجا حواست به دخل و خرجت هست</h3>' +
        '<p style="margin-top:12px;font-size:15px;color:var(--text-secondary);line-height:1.9;">دیگر نیازی به دفتر و دستک، فایل اکسل یا حسابدار جدا ندارید. هر بیعانه نوبت، فروش آنلاین فروشگاه یا تسویه حضوری که انجام شود، خودکار در بخش درآمد ثبت می شود. از آن طرف می توانید تمام هزینه های روزانه و پورسانت همکارانتان را هم وارد کنید تا هر لحظه ببینید آخر ماه دقیقاً چقدر سود خالص برایتان مانده است و مستقیم به شماره شبای خودتان تسویه بگیرید.</p>' +
        '<div style="margin-top:24px;"><a href="#signup" class="btn btn-gold">شروع رایگان</a></div>' +
      '</div>'
    );
  },
  crm: function () {
    return (
      '<div>' +
        '<h3 class="section-h2" style="font-size:clamp(21px,2.1vw,28px);">مشتری های قبلی را برگردانید و مشتری جدید جذب کنید</h3>' +
        '<p style="margin-top:12px;font-size:15px;color:var(--text-secondary);line-height:1.9;">از ارسال پیامک به تفکیک شهر و محله یا افرادی که همین الان در نزدیکی مغازه شما هستند گرفته تا سیستم سکه و اعتبار خرید، کد تخفیف و پیامک یادآوری خودکار؛ همه ابزارهای تبدیل رهگذر به مشتری همیشگی اینجا آماده است.</p>' +
        '<div style="margin-top:24px;"><a href="#signup" class="btn btn-gold">ساخت باشگاه مشتریان</a></div>' +
      '</div>' +
      '<div class="num" style="display:flex;justify-content:center;align-items:center;">' +
        '<div style="width:100%;max-width:420px;background:#0F172A;border-radius:32px;padding:14px 16px 18px;border:3px solid #334155;box-shadow:0 22px 44px rgba(15,23,42,0.2);">' +
          '<div style="width:86px;height:18px;background:#020617;border-radius:999px;margin:0 auto 12px;"></div>' +
          '<div style="text-align:center;color:#fff;margin-bottom:16px;">' +
            '<div style="font-size:11px;color:#94A3B8;">دوشنبه ۱۲ آذر</div>' +
            '<div style="font-size:32px;font-weight:800;letter-spacing:1px;line-height:1.15;">۱۴:۲۵</div>' +
          '</div>' +
          '<div id="crmIphoneFeed" style="display:flex;flex-direction:column;gap:10px;height:184px;overflow:hidden;">' +
            '<div class="crm-sms-card" style="background:rgba(255,255,255,0.12);backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.16);border-radius:16px;padding:11px 14px;color:#fff;transition:transform 0.45s cubic-bezier(0.22,1,0.36,1),opacity 0.45s ease;">' +
              '<div style="display:flex;justify-content:space-between;align-items:center;font-size:10.5px;color:#F0BB09;font-weight:700;margin-bottom:4px;">' +
                '<span>پیامک تبریک تولد و تخفیف</span><span>همین الان</span>' +
              '</div>' +
              '<div style="font-size:12px;line-height:1.65;color:#F8FAFC;">سحر عزیز تولدت مبارک! ۲۰٪ تخفیف ویژه برای نوبت بعدی شما فعال شد. کد: TAVALOD20</div>' +
            '</div>' +
            '<div class="crm-sms-card" style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:11px 14px;color:#fff;opacity:0.82;transition:transform 0.45s cubic-bezier(0.22,1,0.36,1),opacity 0.45s ease;">' +
              '<div style="display:flex;justify-content:space-between;align-items:center;font-size:10.5px;color:#94DED2;font-weight:700;margin-bottom:4px;">' +
                '<span>پیامک تبلیغاتی LBS (کنار مغازه)</span><span>۲ دقیقه پیش</span>' +
              '</div>' +
              '<div style="font-size:12px;line-height:1.65;color:#E2E8F0;">همین الان نزدیک ما هستید! با نشان دادن این پیامک ۱۰٪ تخفیف خرید امروز بگیرید.</div>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>'
    );
  }
};

function renderAccView(view) {
  if (view === 'expense') {
    return (
      '<div style="background:var(--status-danger-bg);border-radius:12px;padding:11px 14px;display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">' +
        '<span style="font-size:12px;color:var(--status-danger-text);font-weight:700;">جمع هزینه های این ماه</span>' +
        '<strong style="font-size:15px;color:var(--status-danger-text);">۶,۲۰۰,۰۰۰ تومان</strong>' +
      '</div>' +
      '<div style="display:grid;gap:7px;">' +
        '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
          '<div><strong style="color:var(--text-heading);">خرید مواد مصرفی</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">دیروز • ثبت دستی</span></div>' +
          '<strong style="color:var(--status-danger-text);">- ۲,۱۰۰,۰۰۰ ت</strong>' +
        '</div>' +
        '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
          '<div><strong style="color:var(--text-heading);">پورسانت همکار</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">۳ روز پیش • خودکار</span></div>' +
          '<strong style="color:var(--status-danger-text);">- ۳,۳۰۰,۰۰۰ ت</strong>' +
        '</div>' +
        '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
          '<div><strong style="color:var(--text-heading);">بسته بندی و ارسال پستی</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">۴ روز پیش • ثبت دستی</span></div>' +
          '<strong style="color:var(--status-danger-text);">- ۸۰۰,۰۰۰ ت</strong>' +
        '</div>' +
      '</div>'
    );
  }
  if (view === 'report') {
    return (
      '<div style="background:#EEF2FF;border-radius:12px;padding:11px 14px;display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">' +
        '<span style="font-size:12px;color:var(--navy-900);font-weight:700;">سود خالص این ماه</span>' +
        '<strong style="font-size:15px;color:var(--navy-900);">۴۲,۳۰۰,۰۰۰ تومان</strong>' +
      '</div>' +
      '<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:7px;margin-bottom:8px;">' +
        '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:8px 10px;text-align:center;">' +
          '<span style="display:block;font-size:10.5px;color:var(--text-muted);">درآمد این ماه</span>' +
          '<strong style="display:block;font-size:12px;color:var(--teal-700);margin-top:3px;">۴۸,۵۰۰,۰۰۰ ت</strong>' +
        '</div>' +
        '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:8px 10px;text-align:center;">' +
          '<span style="display:block;font-size:10.5px;color:var(--text-muted);">هزینه های ماه</span>' +
          '<strong style="display:block;font-size:12px;color:var(--status-danger-text);margin-top:3px;">۶,۲۰۰,۰۰۰ ت</strong>' +
        '</div>' +
      '</div>' +
      '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:10px 12px;">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">' +
          '<strong style="font-size:11.5px;color:var(--text-heading);">نمودار سه ماه گذشته</strong>' +
          '<span style="font-size:10.5px;color:var(--teal-700);font-weight:700;">+ ۲۴٪ رشد</span>' +
        '</div>' +
        '<svg viewBox="0 0 460 104" dir="ltr" style="width:100%;height:auto;display:block;">' +
          '<defs>' +
            '<linearGradient id="accLineGrad" x1="0" y1="0" x2="0" y2="1">' +
              '<stop offset="0%" stop-color="#0C7A6B" stop-opacity="0.22"/>' +
              '<stop offset="100%" stop-color="#0C7A6B" stop-opacity="0"/>' +
            '</linearGradient>' +
          '</defs>' +
          '<line x1="20" y1="26" x2="440" y2="26" stroke="#F1F5F9" stroke-width="1" stroke-dasharray="3 3"/>' +
          '<line x1="20" y1="50" x2="440" y2="50" stroke="#F1F5F9" stroke-width="1" stroke-dasharray="3 3"/>' +
          '<line x1="20" y1="74" x2="440" y2="74" stroke="#E2E8F0" stroke-width="1"/>' +
          '<polygon points="55,62 230,42 405,22 405,74 55,74" fill="url(#accLineGrad)"/>' +
          '<polyline points="55,62 230,42 405,22" fill="none" stroke="#0C7A6B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' +
          '<circle cx="55" cy="62" r="3.5" fill="#fff" stroke="#0C7A6B" stroke-width="2"/>' +
          '<circle cx="230" cy="42" r="3.5" fill="#fff" stroke="#0C7A6B" stroke-width="2"/>' +
          '<circle cx="405" cy="22" r="4" fill="#0C7A6B" stroke="#fff" stroke-width="1.8"/>' +
          '<text x="55" y="51" text-anchor="middle" font-size="10" fill="#64748B" font-family="inherit">۳۱/۵ م</text>' +
          '<text x="230" y="31" text-anchor="middle" font-size="10" fill="#64748B" font-family="inherit">۳۹/۲ م</text>' +
          '<text x="405" y="13" text-anchor="middle" font-size="10" font-weight="700" fill="#0C7A6B" font-family="inherit">۴۸/۵ م</text>' +
          '<text x="55" y="93" text-anchor="middle" font-size="10.5" fill="#64748B" font-family="inherit">مهر</text>' +
          '<text x="230" y="93" text-anchor="middle" font-size="10.5" fill="#64748B" font-family="inherit">آبان</text>' +
          '<text x="405" y="93" text-anchor="middle" font-size="10.5" font-weight="700" fill="#0F2860" font-family="inherit">آذر</text>' +
        '</svg>' +
      '</div>'
    );
  }
  return (
    '<div style="background:var(--teal-50);border-radius:12px;padding:11px 14px;display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">' +
      '<span style="font-size:12px;color:var(--teal-700);font-weight:700;">جمع درآمد این ماه</span>' +
      '<strong style="font-size:15px;color:var(--teal-700);">۴۸,۵۰۰,۰۰۰ تومان</strong>' +
    '</div>' +
    '<div style="display:grid;gap:7px;">' +
      '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
        '<div><strong style="color:var(--text-heading);">فروش محصول (سفارش #۴۸۲۱)</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">امروز • درگاه شاپرک</span></div>' +
        '<strong style="color:var(--teal-700);">+ ۹۸۰,۰۰۰ ت</strong>' +
      '</div>' +
      '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
        '<div><strong style="color:var(--text-heading);">بیعانه نوبت (سارا محمدی)</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">امروز • پرداخت آنلاین</span></div>' +
        '<strong style="color:var(--teal-700);">+ ۲۰۰,۰۰۰ ت</strong>' +
      '</div>' +
      '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
        '<div><strong style="color:var(--text-heading);">تسویه حضوری سالن</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">دیروز • کارتخوان</span></div>' +
        '<strong style="color:var(--teal-700);">+ ۱,۴۵۰,۰۰۰ ت</strong>' +
      '</div>' +
    '</div>'
  );
}

function renderCrmView(view) {
  if (view === 'coins') {
    return (
      '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:12px;padding:12px 14px;display:grid;gap:8px;">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;">' +
          '<strong style="font-size:12.5px;color:var(--text-heading);">کیف پول سکه و اعتبار مشتری</strong>' +
          '<span class="tag-gold" style="font-size:10.5px;">۴۵ سکه فعال</span>' +
        '</div>' +
        '<div style="background:var(--teal-50);border-radius:10px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
          '<span style="color:var(--teal-700);">اعتبار قابل خرج در خرید بعدی:</span>' +
          '<strong style="color:var(--teal-700);">۴۵۰,۰۰۰ تومان</strong>' +
        '</div>' +
        '<span style="font-size:11px;color:var(--text-muted);">مشتری با هر خرید یا معرفی دوستان سکه می گیرد و دفعه بعد از حسابش کم می شود.</span>' +
      '</div>'
    );
  }
  if (view === 'discount') {
    return (
      '<div class="mod-sms-bubble">' +
        '<div style="font-size:11px;color:#F0BB09;font-weight:700;margin-bottom:4px;">پیامک خودکار کد تخفیف و تولد</div>' +
        '«سحر عزیز، به مناسبت تولدت ۲۰٪ تخفیف ویژه برای خرید یا نوبت بعدی شما فعال شد. کد تخفیف: TAVALOD20»' +
      '</div>'
    );
  }
  if (view === 'reminder') {
    return (
      '<div class="mod-sms-bubble">' +
        '<div style="font-size:11px;color:#F0BB09;font-weight:700;margin-bottom:4px;">یادآوری خودکار مشتریان قدیمی</div>' +
        '«مریم جان، ۶۰ روز از آخرین حضورت پیش ما گذشته! منتظر دیدنت هستیم؛ با کد BAZGASHT یک هدیه ویژه بگیر.»' +
      '</div>'
    );
  }
  return (
    '<div style="display:grid;gap:8px;">' +
      '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
        '<div><strong style="color:var(--text-heading);">ارسال پیامک به تفکیک شهر و محله</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">انتخاب کل ایران یا محله های اطراف کسب و کار</span></div>' +
        '<span class="tag-teal" style="font-size:10.5px;">هدفمند</span>' +
      '</div>' +
      '<div style="background:var(--bg-surface);border:1px solid var(--border-subtle);border-radius:11px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
        '<div><strong style="color:var(--text-heading);">افراد حاضر در کنار مغازه شما</strong><span style="display:block;font-size:10.5px;color:var(--text-muted);">ارسال پیامک لحظه ای به رهگذران شعاع ۵۰۰ متری</span></div>' +
        '<span class="tag-gold" style="font-size:10.5px;">جذب فوری</span>' +
      '</div>' +
    '</div>'
  );
}

function switchCrmView(view, btn) {
  document.querySelectorAll('.crm-subtab').forEach(function (t) {
    t.style.background = 'var(--bg-surface)';
    t.style.color = 'var(--text-secondary)';
    t.style.border = '1px solid var(--border-subtle)';
  });
  if (btn) {
    btn.style.background = 'var(--navy-900)';
    btn.style.color = '#fff';
    btn.style.border = 'none';
  }
  const body = document.getElementById('crmMiniBody');
  if (body) body.innerHTML = renderCrmView(view);
}

function switchAccView(view, btn) {
  document.querySelectorAll('.acc-subtab').forEach(function (t) {
    t.style.background = 'transparent';
    t.style.color = 'var(--text-secondary)';
  });
  if (btn) {
    btn.style.background = 'var(--navy-900)';
    btn.style.color = '#fff';
  }
  const body = document.getElementById('accMiniBody');
  if (body) body.innerHTML = renderAccView(view);
}

function setModuleTab(key, btn) {
  if (btn) {
    document.querySelectorAll('.mod-tab').forEach(function (t) { t.classList.remove('active'); });
    btn.classList.add('active');
    btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
  }
  const renderer = moduleRenderers[key] || moduleRenderers.overview;
  const panel = document.getElementById('modPanel');
  if (!panel) return;
  panel.classList.remove('animate-in');
  void panel.offsetWidth;
  panel.classList.add('animate-in');
  panel.innerHTML = renderer();
}
setModuleTab('overview');

// Live order ticker inside Store tab
const liveOrders = [
  { id: '۴۸۲۲', city: 'اصفهان', item: 'سرم مراقبت پوست', price: '+ ۹۸۰,۰۰۰ ت' },
  { id: '۴۸۲۳', city: 'مشهد', item: 'پکیج ماسک مو', price: '+ ۶۴۰,۰۰۰ ت' },
  { id: '۴۸۲۴', city: 'تهران', item: 'روغن آرگان اصل', price: '+ ۴۹۰,۰۰۰ ت' },
  { id: '۴۸۲۵', city: 'تبریز', item: 'کرم آبرسان روز', price: '+ ۷۲۰,۰۰۰ ت' }
];
let liveOrdIdx = 0;
setInterval(function () {
  const feed = document.getElementById('liveStoreFeed');
  if (!feed) return;
  const o = liveOrders[liveOrdIdx % liveOrders.length];
  liveOrdIdx++;
  const firstOld = feed.firstElementChild ? feed.firstElementChild.outerHTML : '';
  const newRow =
    '<div class="sim-slide-up" style="background:var(--teal-50);border-radius:12px;padding:10px 13px;display:flex;justify-content:space-between;align-items:center;font-size:12px;">' +
      '<div><strong style="color:var(--text-heading);">سفارش #' + o.id + ' • ' + o.city + '</strong><span style="display:block;font-size:11px;color:var(--text-muted);">' + o.item + ' • همین الان پرداخت شد</span></div>' +
      '<strong style="color:var(--teal-700);">' + o.price + ' ✓</strong>' +
    '</div>';
  feed.innerHTML = newRow + (firstOld ? firstOld.replace('background:var(--teal-50);', 'background:var(--bg-surface);border:1px solid var(--border-subtle);') : '');
}, 3200);

// Live iPhone SMS ticker inside CRM tab
const crmSmsList = [
  { tag: 'پیامک تبریک تولد و تخفیف', color: '#F0BB09', text: 'سحر عزیز تولدت مبارک! ۲۰٪ تخفیف ویژه برای نوبت بعدی شما فعال شد. کد: TAVALOD20' },
  { tag: 'پیامک تبلیغاتی LBS (کنار مغازه)', color: '#94DED2', text: 'همین الان نزدیک ما هستید! با نشان دادن این پیامک ۱۰٪ تخفیف خرید امروز بگیرید.' },
  { tag: 'پیامک یادآوری خودکار', color: '#F0BB09', text: 'مریم جان، ۶۰ روز از آخرین حضورت گذشته! با کد BAZGASHT یک هدیه ویژه بگیر.' },
  { tag: 'کیف پول سکه و اعتبار خرید', color: '#94DED2', text: 'تبریک! ۴۵۰,۰۰۰ تومان اعتبار سکه در حساب شما فعال شد و در خرید بعدی قابل خرج است.' }
];
let crmSmsIdx = 2;
setInterval(function () {
  const iphoneFeed = document.getElementById('crmIphoneFeed');
  if (!iphoneFeed) return;
  const item = crmSmsList[crmSmsIdx % crmSmsList.length];
  crmSmsIdx++;
  const cards = iphoneFeed.querySelectorAll('.crm-sms-card');
  const firstCard = cards[0];
  const secondCard = cards[1];
  if (secondCard) {
    secondCard.style.opacity = '0';
    secondCard.style.transform = 'translateY(22px)';
  }
  if (firstCard) {
    firstCard.style.opacity = '0.78';
    firstCard.style.transform = 'translateY(8px)';
  }
  setTimeout(function () {
    if (!document.getElementById('crmIphoneFeed')) return;
    const keptHtml = firstCard
      ? '<div class="crm-sms-card" style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:11px 14px;color:#fff;opacity:0.82;transition:transform 0.45s cubic-bezier(0.22,1,0.36,1),opacity 0.45s ease;">' +
          firstCard.innerHTML.replace('<span>همین الان</span>', '<span>۲ دقیقه پیش</span>') +
        '</div>'
      : '';
    iphoneFeed.innerHTML =
      '<div class="crm-sms-card" style="background:rgba(255,255,255,0.12);backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.16);border-radius:16px;padding:11px 14px;color:#fff;opacity:0;transform:translateY(-22px);transition:transform 0.45s cubic-bezier(0.22,1,0.36,1),opacity 0.45s ease;">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;font-size:10.5px;color:' + item.color + ';font-weight:700;margin-bottom:4px;">' +
          '<span>' + item.tag + '</span><span>همین الان</span>' +
        '</div>' +
        '<div style="font-size:12px;line-height:1.65;color:#F8FAFC;">' + item.text + '</div>' +
      '</div>' + keptHtml;
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        const incoming = iphoneFeed.firstElementChild;
        if (incoming) {
          incoming.style.opacity = '1';
          incoming.style.transform = 'translateY(0)';
        }
      });
    });
  }, 420);
}, 3600);
