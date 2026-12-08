// INTERACTIVE MOBILE APP SIMULATOR STATE
let simTab = 'today';
let simRevenue = 4200000;
const simClients = [
  { name: 'سحر احمدی', phone: '۰۹۱۲۳۴۵۶۷۸۹', coins: 35 },
  { name: 'نگار کریمی', phone: '۰۹۳۵۱۱۱۲۲۳۳', coins: 20 },
  { name: 'مریم حسینی', phone: '۰۹۱۹۴۴۵۵۶۶۷', coins: 15 }
];
const simBookings = [
  { client: 'نگار کریمی', service: 'رنگ و لایت', time: '۱۲:۰۰', paid: true },
  { client: 'مریم حسینی', service: 'کاشت ناخن', time: '۱۴:۳۰', paid: false }
];
const simProducts = [
  { title: 'سرم مراقبت پوست', price: '۹۸۰,۰۰۰', stock: 'موجود' },
  { title: 'پکیج ماسک مو', price: '۶۴۰,۰۰۰', stock: 'موجود' }
];

let notifTimer = null;
function triggerIosNotif(type, title, body) {
  const box = document.getElementById('iosNotif');
  const ico = document.getElementById('iosNotifIco');
  document.getElementById('iosNotifTitle').textContent = title;
  document.getElementById('iosNotifBody').textContent = body;
  ico.className = 'ios-notif-ico' + (type === 'gold' ? ' gold' : '');
  ico.textContent = type === 'gold' ? '✓' : '✉';
  box.classList.add('show');
  clearTimeout(notifTimer);
  notifTimer = setTimeout(function () { box.classList.remove('show'); }, 3600);
}

function setSimTab(tab) {
  simTab = tab;
  document.querySelectorAll('.sim-nav-btn').forEach(function (b) { b.classList.remove('active'); });
  if (tab === 'today') document.getElementById('navToday').classList.add('active');
  if (tab === 'book') document.getElementById('navBook').classList.add('active');
  if (tab === 'store') document.getElementById('navStore').classList.add('active');
  if (tab === 'money') document.getElementById('navMoney').classList.add('active');
  renderSim();
}

function renderSim() {
  const box = document.getElementById('simContent');
  if (simTab === 'today') {
    box.innerHTML =
      '<div class="sim-card num" style="background:linear-gradient(135deg,#070D1F 0%,#0F2860 100%);color:#fff;border:none;">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;">' +
          '<span style="font-size:11px;color:#94DED2;">درآمد امروز کسب و کار</span>' +
          '<span style="font-size:10px;background:rgba(16,185,129,0.22);color:#6EE7B7;padding:2px 8px;border-radius:999px;font-weight:700;">+ ۲۴٪ رشد</span>' +
        '</div>' +
        '<strong style="display:block;font-size:21px;color:#F0BB09;margin-top:6px;">' + (simRevenue + 1450000).toLocaleString('fa-IR') + ' تومان</strong>' +
      '</div>' +
      '<div style="display:grid;gap:9px;" class="num">' +
        '<button type="button" class="sim-card" onclick="setSimTab(\'store\')" style="width:100%;display:flex;justify-content:space-between;align-items:center;gap:8px;cursor:pointer;text-align:right;font-family:inherit;">' +
          '<div><strong style="display:block;font-size:13px;color:var(--text-heading);">🛍️ فروشگاه آنلاین</strong><span style="font-size:11px;color:var(--text-muted);">۱۴ سفارش جدید ثبت شد</span></div>' +
          '<span style="font-size:11.5px;font-weight:800;color:var(--teal-700);white-space:nowrap;flex-shrink:0;">۳,۲۰۰,۰۰۰ ت ←</span>' +
        '</button>' +
        '<button type="button" class="sim-card" onclick="setSimTab(\'book\')" style="width:100%;display:flex;justify-content:space-between;align-items:center;gap:8px;cursor:pointer;text-align:right;font-family:inherit;">' +
          '<div><strong style="display:block;font-size:13px;color:var(--text-heading);">📅 نوبت های امروز</strong><span style="font-size:11px;color:var(--text-muted);">۶ نوبت قطعی • بعدی ۱۴:۳۰</span></div>' +
          '<span style="font-size:11.5px;font-weight:800;color:var(--navy-900);white-space:nowrap;flex-shrink:0;">مشاهده ←</span>' +
        '</button>' +
        '<button type="button" class="sim-card" onclick="openSimTrap(\'باشگاه مشتریان خودتان را فعال کنید\')" style="width:100%;display:flex;justify-content:space-between;align-items:center;gap:8px;cursor:pointer;text-align:right;font-family:inherit;">' +
          '<div><strong style="display:block;font-size:13px;color:var(--text-heading);">🎁 باشگاه مشتریان</strong><span style="font-size:11px;color:var(--text-muted);">۱۴۸ مشتری جدید</span></div>' +
          '<span style="font-size:11.5px;font-weight:800;color:var(--teal-700);white-space:nowrap;flex-shrink:0;">ارسال پیامک ←</span>' +
        '</button>' +
      '</div>';
  } else if (simTab === 'book') {
    box.innerHTML =
      '<div style="display:grid;grid-template-columns:1fr 1fr;gap:9px;" class="num">' +
        '<div class="sim-card" style="text-align:center;"><span style="font-size:11px;color:var(--text-muted);display:block;">نوبت های امروز</span><strong style="font-size:16px;color:var(--text-heading);">۶ نوبت</strong></div>' +
        '<div class="sim-card" style="text-align:center;"><span style="font-size:11px;color:var(--text-muted);display:block;">بیعانه واریزی</span><strong style="font-size:16px;color:var(--teal-700);">۱,۲۵۰,۰۰۰ ت</strong></div>' +
      '</div>' +
      '<div style="font-size:11.5px;font-weight:700;color:var(--text-muted);">گزارش لیست نوبت ها:</div>' +
      '<div style="display:grid;gap:8px;" class="num">' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">سارا محمدی • ساعت ۱۰:۰۰</strong><span style="font-size:11px;color:var(--text-muted);">کاشت ناخن</span></div>' +
          '<span class="tag-teal" style="font-size:10px;">بیعانه ✓</span>' +
        '</div>' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">نگار کریمی • ساعت ۱۲:۰۰</strong><span style="font-size:11px;color:var(--text-muted);">رنگ و لایت</span></div>' +
          '<span class="tag-teal" style="font-size:10px;">بیعانه ✓</span>' +
        '</div>' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">مریم حسینی • ساعت ۱۴:۳۰</strong><span style="font-size:11px;color:var(--text-muted);">اکستنشن مژه</span></div>' +
          '<span class="tag-gold" style="font-size:10px;">منتظر واریز</span>' +
        '</div>' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">الهام موسوی • ساعت ۱۵:۳۰</strong><span style="font-size:11px;color:var(--text-muted);">میکاپ</span></div>' +
          '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;background:var(--status-danger-bg);color:var(--status-danger-text);">انصراف داده</span>' +
        '</div>' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">زهرا رضایی • ساعت ۱۷:۰۰</strong><span style="font-size:11px;color:var(--text-muted);">اصلاح و ابرو</span></div>' +
          '<span class="tag-teal" style="font-size:10px;">بیعانه ✓</span>' +
        '</div>' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">نسترن شریفی • ساعت ۱۸:۳۰</strong><span style="font-size:11px;color:var(--text-muted);">کوتاهی مو</span></div>' +
          '<span class="tag-teal" style="font-size:10px;">بیعانه ✓</span>' +
        '</div>' +
      '</div>';
  } else if (simTab === 'store') {
    box.innerHTML =
      '<div style="display:grid;grid-template-columns:1fr 1fr;gap:9px;" class="num">' +
        '<div class="sim-card" style="text-align:center;"><span style="font-size:11px;color:var(--text-muted);display:block;">فروش این ماه</span><strong style="font-size:15px;color:var(--teal-700);">۱۸,۴۰۰,۰۰۰ ت</strong></div>' +
        '<div class="sim-card" style="text-align:center;"><span style="font-size:11px;color:var(--text-muted);display:block;">سفارش های فعال</span><strong style="font-size:15px;color:var(--text-heading);">۱۴ سفارش</strong></div>' +
      '</div>' +
      '<div style="font-size:11.5px;font-weight:700;color:var(--text-muted);">گزارش محصولات پرفروش:</div>' +
      '<div style="display:grid;gap:8px;" class="num">' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">سرم مراقبت پوست</strong><span style="font-size:11px;color:var(--text-muted);">۱۲ عدد فروش • موجودی ۸</span></div>' +
          '<strong style="font-size:12px;color:var(--teal-700);">۹۸۰,۰۰۰ ت</strong>' +
        '</div>' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">پکیج ماسک مو</strong><span style="font-size:11px;color:var(--text-muted);">۸ عدد فروش • موجودی ۵</span></div>' +
          '<strong style="font-size:12px;color:var(--teal-700);">۶۴۰,۰۰۰ ت</strong>' +
        '</div>' +
        '<div class="sim-card" style="display:flex;justify-content:space-between;align-items:center;">' +
          '<div><strong style="display:block;font-size:12.5px;color:var(--text-heading);">روغن آرگان اصل</strong><span style="font-size:11px;color:var(--text-muted);">۶ عدد فروش • موجودی ۱۴</span></div>' +
          '<strong style="font-size:12px;color:var(--teal-700);">۴۹۰,۰۰۰ ت</strong>' +
        '</div>' +
      '</div>';
  } else {
    const net = simRevenue + 44300000 - 6200000;
    box.innerHTML =
      '<div class="sim-card num" style="background:linear-gradient(135deg,#070D1F 0%,#0F2860 100%);color:#fff;border:none;">' +
        '<span style="font-size:11.5px;color:#94DED2;display:block;">سود خالص قابل برداشت</span>' +
        '<strong style="font-size:21px;color:#F0BB09;display:block;margin-top:5px;">' + net.toLocaleString('fa-IR') + ' تومان</strong>' +
      '</div>' +
      '<div class="sim-card num" style="display:grid;gap:10px;font-size:12.5px;">' +
        '<div style="display:flex;justify-content:space-between;"><span>جمع درآمد ماه</span><strong style="color:var(--teal-700);">+ ۴۸,۵۰۰,۰۰۰ ت</strong></div>' +
        '<div style="display:flex;justify-content:space-between;"><span>هزینه ها و پورسانت</span><strong style="color:var(--status-danger-text);">- ۶,۲۰۰,۰۰۰ ت</strong></div>' +
        '<div style="display:flex;justify-content:space-between;border-top:1px solid var(--border-subtle);padding-top:8px;"><span>وضعیت تسویه شبا</span><strong style="color:var(--text-heading);">آماده واریز</strong></div>' +
      '</div>' +
      '<button class="btn btn-gold" style="width:100%;" onclick="openSimTrap(\'شماره شبا و درگاه واقعی را فعال کنید\')">برداشت به کارت بانکی</button>';
  }
}

function openSimTrap(customTitle) {
  const overlay = document.getElementById('simTrapOverlay');
  const titleEl = document.getElementById('simTrapTitle');
  const formWrap = document.getElementById('simTrapFormWrap');
  const successEl = document.getElementById('simTrapSuccess');
  if (!overlay) return;
  if (titleEl && customTitle) titleEl.textContent = customTitle;
  if (formWrap) formWrap.style.display = 'grid';
  if (successEl) successEl.style.display = 'none';
  overlay.style.display = 'flex';
  const inp = document.getElementById('simTrapPhone');
  if (inp) setTimeout(function () { inp.focus(); }, 120);
}

function closeSimTrap() {
  const overlay = document.getElementById('simTrapOverlay');
  if (overlay) overlay.style.display = 'none';
}

function submitSimTrap() {
  const inp = document.getElementById('simTrapPhone');
  const formWrap = document.getElementById('simTrapFormWrap');
  const successEl = document.getElementById('simTrapSuccess');
  if (!inp || !formWrap || !successEl) return;
  const val = inp.value.trim();
  if (val.length < 10) {
    inp.style.borderColor = '#DC2626';
    inp.focus();
    return;
  }
  inp.style.borderColor = '';
  const heroInp = document.getElementById('heroPhoneInput');
  if (heroInp) heroInp.value = val;
  formWrap.style.display = 'none';
  successEl.style.display = 'block';
  successEl.innerHTML = '<strong>عالی! پنل رایگان شما آماده شد ✓</strong><br/>لینک ورود به پنل اختصاصی به شماره <strong>' + val + '</strong> پیامک شد.';
  triggerIosNotif('gold', 'پنل اختصاصی شما ساخته شد', 'لینک ورود به پنل به شماره شما پیامک گردید.');
}
setSimTab('today');

const randomNotifs = [
  ['gold', 'واریز بیعانه شاپرک', '+ ۲۵۰,۰۰۰ تومان از خانم احمدی به حساب شما واریز شد.'],
  ['teal', 'پیامک یادآور ۲۴ ساعته', 'یادآوری نوبت فردا برای ۳ مشتری ارسال شد.'],
  ['gold', 'سفارش آنلاین جدید', '۱ سفارش جدید به مبلغ ۹۸۰,۰۰۰ تومان ثبت و پرداخت شد.'],
  ['teal', 'تبریک تولد خودکار', 'پیامک هدیه تولد برای سحر کریمی ارسال گردید.']
];
let rndIdx = 0;
setInterval(function () {
  const box = document.getElementById('iosNotif');
  if (box && box.classList.contains('show')) return;
  const item = randomNotifs[rndIdx % randomNotifs.length];
  rndIdx++;
  triggerIosNotif(item[0], item[1], item[2]);
}, 6500);
