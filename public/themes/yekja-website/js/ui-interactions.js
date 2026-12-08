function toggleFooterSeo() {
  const box = document.getElementById('ykSeoBox');
  const btn = document.getElementById('ykSeoToggle');
  if (!box || !btn) return;
  const expanded = box.classList.toggle('expanded');
  btn.textContent = expanded ? 'بستن ⌃' : 'مشاهده بیشتر ⌄';
}

function toggleFaq(btn) {
  const item = btn.closest('.faq-item');
  if (!item) return;
  const isOpen = item.classList.contains('open');
  document.querySelectorAll('#faq .faq-item.open').forEach(function (el) {
    el.classList.remove('open');
  });
  if (!isOpen) item.classList.add('open');
}

let jobsPaused = false;
let jobsPauseTimer = null;
function nudgeJobs(delta) {
  const track = document.getElementById('jobTrack');
  if (!track) return;
  jobsPaused = true;
  clearTimeout(jobsPauseTimer);
  const half = track.scrollWidth / 2;
  if (track.scrollLeft + delta <= 10) track.scrollLeft += half;
  else if (track.scrollLeft + delta >= half) track.scrollLeft -= half;
  track.scrollBy({ left: delta, behavior: 'smooth' });
  jobsPauseTimer = setTimeout(function () { jobsPaused = false; }, 900);
}
(function initJobMarquee() {
  const track = document.getElementById('jobTrack');
  const marquee = document.getElementById('jobMarquee');
  if (!track || !marquee) return;
  marquee.innerHTML += marquee.innerHTML;
  track.scrollLeft = track.scrollWidth / 2;
  track.addEventListener('mouseenter', function () { jobsPaused = true; });
  track.addEventListener('mouseleave', function () { jobsPaused = false; });
  function tickJobs() {
    if (!jobsPaused) {
      const half = track.scrollWidth / 2;
      track.scrollLeft -= 0.6;
      if (track.scrollLeft <= 1) track.scrollLeft = half;
    }
    requestAnimationFrame(tickJobs);
  }
  requestAnimationFrame(tickJobs);
})();

// Pro Tools Matrix (60fps GPU Spotlight + Seamless LTR Loop)
(function initProTools() {
  const rowsEl = document.getElementById('proToolsRows');
  const wall = document.getElementById('proToolsWall');
  const veil = document.getElementById('proSpotlightVeil');
  const band = document.getElementById('pro-tools');
  if (!rowsEl || !wall || !veil || !band) return;

  const tools = [
    { name: 'شاپرک', bg: 'linear-gradient(135deg,#059669,#10B981)', svg: '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>' },
    { name: 'نوبت دهی', bg: 'linear-gradient(135deg,#2563EB,#3B82F6)', svg: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>' },
    { name: 'فروشگاه', bg: 'linear-gradient(135deg,#E11D48,#F43F5E)', svg: '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>' },
    { name: 'پیامک LBS', bg: 'linear-gradient(135deg,#D97706,#F59E0B)', svg: '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>' },
    { name: 'حسابداری', bg: 'linear-gradient(135deg,#0C7A6B,#14B8A6)', svg: '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>' },
    { name: 'سکه هدیه', bg: 'linear-gradient(135deg,#CA8A04,#EAB308)', svg: '<circle cx="12" cy="12" r="8"/><path d="M9.5 9.5c.5-1 1.5-1.5 2.5-1.5 1.5 0 2.5.8 2.5 2s-1 1.8-2.5 2c-1.5.2-2.5.8-2.5 2s1 2 2.5 2c1 0 2-.5 2.5-1.5"/>' },
    { name: 'کد تخفیف', bg: 'linear-gradient(135deg,#7C3AED,#8B5CF6)', svg: '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>' },
    { name: 'لینک بیو', bg: 'linear-gradient(135deg,#DB2777,#EC4899)', svg: '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>' },
    { name: 'تسویه شبا', bg: 'linear-gradient(135deg,#0284C7,#0EA5E9)', svg: '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>' },
    { name: 'یادآور', bg: 'linear-gradient(135deg,#EA580C,#F97316)', svg: '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>' },
    { name: 'پست و ارسال', bg: 'linear-gradient(135deg,#4F46E5,#6366F1)', svg: '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>' },
    { name: 'باشگاه', bg: 'linear-gradient(135deg,#0D9488,#2DD4BF)', svg: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>' },
    { name: 'گزارش سود', bg: 'linear-gradient(135deg,#15803D,#22C55E)', svg: '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>' },
    { name: 'پورسانت', bg: 'linear-gradient(135deg,#9333EA,#A855F7)', svg: '<line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>' },
    { name: 'دامنه', bg: 'linear-gradient(135deg,#1D4ED8,#38BDF8)', svg: '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>' },
    { name: 'فاکتور', bg: 'linear-gradient(135deg,#BE123C,#FB7185)', svg: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>' }
  ];

  let rowsHtml = '';
  const durations = [42, 48, 40, 50, 44, 46];
  for (let r = 0; r < 6; r++) {
    let seq = '';
    for (let i = 0; i < 20; i++) {
      const t = tools[(i + r * 5) % tools.length];
      seq +=
        '<div class="pro-tile" style="background:' + t.bg + ';">' +
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">' + t.svg + '</svg>' +
          '<span>' + t.name + '</span>' +
        '</div>';
    }
    rowsHtml +=
      '<div class="pro-marquee-row" style="margin-bottom:' + (r < 5 ? '11px' : '0') + ';">' +
        '<div class="pro-marquee-track" style="animation-duration:' + durations[r] + 's;">' + seq + seq + '</div>' +
      '</div>';
  }
  rowsEl.innerHTML = rowsHtml;

  let targetX = wall.clientWidth * 0.35;
  let targetY = wall.clientHeight * 0.5;
  let curX = targetX;
  let curY = targetY;
  let rafId = null;
  veil.style.transform = 'translate3d(' + curX.toFixed(1) + 'px,' + curY.toFixed(1) + 'px,0)';

  function animateSpot() {
    curX += (targetX - curX) * 0.22;
    curY += (targetY - curY) * 0.22;
    veil.style.transform = 'translate3d(' + curX.toFixed(1) + 'px,' + curY.toFixed(1) + 'px,0)';
    if (Math.abs(targetX - curX) > 0.3 || Math.abs(targetY - curY) > 0.3) {
      rafId = requestAnimationFrame(animateSpot);
    } else {
      rafId = null;
    }
  }

  band.addEventListener('mousemove', function (e) {
    const rect = wall.getBoundingClientRect();
    targetX = e.clientX - rect.left;
    targetY = e.clientY - rect.top;
    if (!rafId) rafId = requestAnimationFrame(animateSpot);
  });
})();
