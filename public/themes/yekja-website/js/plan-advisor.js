function handlePhoneSignup(e, inputId) {
  e.preventDefault();
  const input = document.getElementById(inputId);
  const phone = (input ? input.value : '').trim();
  const targetUrl = 'https://yekja.app/login' + (phone ? ('?phone=' + encodeURIComponent(phone)) : '');
  window.location.href = targetUrl;
  return false;
}

function scrollJobs(delta) {
  document.getElementById('jobTrack').scrollBy({ left: delta, behavior: 'smooth' });
}

// PRICING CYCLE SWITCHER
// Telegram-Style Smart Plan Advisor Bot
const botState = { job: '', jobLabel: '', team: 1, teamLabel: '', volume: 'medium' };
const botJobs = [
  { key: 'beauty', label: 'سالن زیبایی و ناخن' },
  { key: 'clinic', label: 'مطب و کلینیک' },
  { key: 'legal', label: 'وکالت و مشاوره' },
  { key: 'store', label: 'فروشگاه آنلاین' },
  { key: 'cafe', label: 'کافه و شیرینی پزی' },
  { key: 'gym', label: 'باشگاه و آموزشگاه' },
  { key: 'repair', label: 'تعمیرگاه و خدمات فنی' },
  { key: 'other', label: 'سایر مشاغل' }
];
const botStep3ByJob = {
  beauty: {
    q: 'ماهانه حدوداً چند تا نوبت دارید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ نوبت در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ نوبت در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ نوبت در ماه' }
    ]
  },
  clinic: {
    q: 'ماهانه حدوداً چند تا ویزیت دارید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ ویزیت در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ ویزیت در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ ویزیت در ماه' }
    ]
  },
  legal: {
    q: 'ماهانه حدوداً چند جلسه مشاوره یا پرونده دارید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ جلسه در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ جلسه در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ جلسه در ماه' }
    ]
  },
  store: {
    q: 'ماهانه حدوداً چند تا سفارش ثبت می کنید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ سفارش در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ سفارش در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ سفارش در ماه' }
    ]
  },
  cafe: {
    q: 'ماهانه حدوداً چند تا سفارش دارید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ سفارش در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ سفارش در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ سفارش در ماه' }
    ]
  },
  gym: {
    q: 'ماهانه حدوداً چند تا ثبت نام یا عضو فعال دارید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ نفر در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ نفر در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ نفر در ماه' }
    ]
  },
  repair: {
    q: 'ماهانه حدوداً چند تا پذیرش یا فاکتور دارید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ پذیرش در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ پذیرش در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ پذیرش در ماه' }
    ]
  },
  other: {
    q: 'ماهانه حدوداً چند تا مشتری یا تراکنش دارید؟',
    opts: [
      { v: 'starter', t: 'زیر ۲۰ تا در ماه' },
      { v: 'medium', t: '۲۰ تا ۱۵۰ تا در ماه' },
      { v: 'high', t: '۱۵۰ تا ۵۰۰ تا در ماه' }
    ]
  }
};
const advisorPlans = {
  basic: {
    name: 'پنل پایه',
    monthly: '۳۹۰,۰۰۰ ت',
    six: '۱,۹۸۰,۰۰۰ ت',
    sixSub: 'ماهی ۳۳۰ ت',
    yearly: '۳,۵۰۰,۰۰۰ ت',
    yearlySub: 'ماهی ۲۹۲ ت • ۲۵٪ تخفیف'
  },
  pro: {
    name: 'پنل حرفه ای',
    monthly: '۵۹۰,۰۰۰ ت',
    six: '۲,۹۸۰,۰۰۰ ت',
    sixSub: 'ماهی ۴۹۶ ت + .ir',
    yearly: '۵,۳۰۰,۰۰۰ ت',
    yearlySub: 'ماهی ۴۴۱ ت + دامنه .ir هدیه'
  },
  ent: {
    name: 'پنل سازمانی',
    monthly: '۱,۲۹۰,۰۰۰ ت',
    six: '۶,۵۰۰,۰۰۰ ت',
    sixSub: 'ماهی ۱,۰۸۳ ت',
    yearly: '۱۱,۵۰۰,۰۰۰ ت',
    yearlySub: 'ماهی ۹۵۸ ت + VIP'
  }
};

function tgScrollBottom() {
  const f = document.getElementById('tgBotFeed');
  if (f) f.scrollTop = f.scrollHeight;
}
function tgRemoveKbd() {
  document.querySelectorAll('#tgBotFeed .tg-kbd').forEach(function (k) { k.remove(); });
}
function tgAddUser(text) {
  const f = document.getElementById('tgBotFeed');
  if (!f) return;
  f.insertAdjacentHTML('beforeend', '<div class="tg-msg-user"><span>' + text + '</span><span style="font-size:10px;opacity:0.75;">✓✓</span></div>');
  tgScrollBottom();
}
function tgAddBot(html, kbdHtml, extraClass) {
  const f = document.getElementById('tgBotFeed');
  if (!f) return;
  const typing = document.createElement('div');
  typing.className = 'tg-msg-bot';
  typing.style.color = 'var(--text-muted)';
  typing.style.fontSize = '12px';
  typing.textContent = 'در حال بررسی...';
  f.appendChild(typing);
  tgScrollBottom();
  setTimeout(function () {
    typing.remove();
    const cls = 'tg-msg-bot' + (extraClass ? ' ' + extraClass : '');
    f.insertAdjacentHTML('beforeend', '<div class="' + cls + '">' + html + '</div>' + (kbdHtml || ''));
    tgScrollBottom();
  }, 260);
}

function startAdvisorBot() {
  const f = document.getElementById('tgBotFeed');
  if (!f) return;
  f.innerHTML = '';
  const kbd =
    '<div class="tg-kbd">' +
      botJobs.map(function (j) {
        return '<button type="button" class="tg-kbd-btn" onclick="botPickJob(\'' + j.key + '\',\'' + j.label + '\')">' + j.label + '</button>';
      }).join('') +
    '</div>';
  f.innerHTML = '<div class="tg-msg-bot">سلام! 👋 من مشاور هوشمند یکجا هستم. برای اینکه دقیق بگویم کدام پنل به دردتان می خورد، اول بگویید <strong>شغلت چیه؟</strong></div>' + kbd;
}

function botPickJob(key, label) {
  botState.job = key;
  botState.jobLabel = label;
  tgRemoveKbd();
  tgAddUser(label);
  const kbd =
    '<div class="tg-kbd">' +
      '<button type="button" class="tg-kbd-btn" onclick="botPickTeam(1,\'فقط خودم هستم (۱ نفر)\')">فقط خودم هستم (۱ نفر)</button>' +
      '<button type="button" class="tg-kbd-btn" onclick="botPickTeam(3,\'تیم کوچک (۲ تا ۳ همکار)\')">تیم کوچک (۲ تا ۳ همکار)</button>' +
      '<button type="button" class="tg-kbd-btn" onclick="botPickTeam(4,\'مجموعه بزرگ (۴ نفر به بالا)\')">مجموعه بزرگ (۴ نفر به بالا)</button>' +
    '</div>';
  const intro = key === 'other' ? 'بسیار خوب!' : 'چه شغل خوبی!';
  tgAddBot(intro + ' الان <strong>چند نفر هستید</strong> و همکار هم دارید؟', kbd);
}

function botPickTeam(size, label) {
  botState.team = size;
  botState.teamLabel = label;
  tgRemoveKbd();
  tgAddUser(label);
  const step3 = botStep3ByJob[botState.job] || botStep3ByJob.other;
  const kbd =
    '<div class="tg-kbd">' +
      step3.opts.map(function (o) {
        return '<button type="button" class="tg-kbd-btn" onclick="botPickVol(\'' + o.v + '\',\'' + o.t + '\')">' + o.t + '</button>';
      }).join('') +
    '</div>';
  tgAddBot(step3.q, kbd);
}

function botPickVol(vol, label) {
  botState.volume = vol;
  tgRemoveKbd();
  tgAddUser(label);

  let tier = 'basic';
  if (botState.team >= 4) tier = 'ent';
  else if (botState.team === 3 || vol === 'high') tier = 'pro';
  const plan = advisorPlans[tier];

  const resultHtml =
    '<div style="color:var(--teal-700);font-weight:800;margin-bottom:4px;">پیشنهاد من برای ' + botState.jobLabel + ': <strong>' + plan.name + '</strong></div>' +
    '<div class="tg-prices-mini">' +
      '<div class="tg-price-pill"><span style="color:var(--text-muted);display:block;">ماهانه</span><strong style="display:block;font-size:13.5px;color:var(--text-heading);margin-top:3px;">' + plan.monthly + '</strong></div>' +
      '<div class="tg-price-pill"><span style="color:var(--text-muted);display:block;">۶ ماهه</span><strong style="display:block;font-size:13.5px;color:var(--teal-700);margin-top:3px;">' + plan.six + '</strong></div>' +
      '<div class="tg-price-pill star"><span style="color:#F0BB09;font-weight:800;display:block;">سالانه (پیشنهاد ویژه)</span><strong style="display:block;font-size:14px;color:#FFFFFF;margin-top:3px;">' + plan.yearly + '</strong></div>' +
    '</div>' +
    '<div style="font-size:12.5px;color:var(--text-secondary);">میتونی همین الان پنل رایگان پایه رو بسازی و کل ابزار رو تست کنی</div>';

  const kbd =
    '<div class="tg-kbd tg-kbd-result" style="margin-top:6px;align-items:center;">' +
      '<a href="#signup" class="btn btn-gold" style="flex:1;min-width:160px;justify-content:center;">شروع رایگان</a>' +
      '<a href="/pricing" class="btn btn-ghost btn-sm">تعرفه‌ها</a>' +
      '<button type="button" onclick="startAdvisorBot()" style="background:none;border:none;color:var(--text-muted);font-size:12px;cursor:pointer;padding:6px 8px;">شروع مجدد ↺</button>' +
    '</div>';
  tgAddBot(resultHtml, kbd, 'tg-msg-result');
}
startAdvisorBot();
