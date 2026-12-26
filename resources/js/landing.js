import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Landing theme helper: 'system' follows prefers-color-scheme live, 'light'/'dark' are explicit.
const mq = window.matchMedia('(prefers-color-scheme: dark)');
const ORDER = ['system', 'light', 'dark'];

const readMode = () => {
    try {
        const t = localStorage.getItem('theme');
        if (t === 'dark' || t === 'light') return t;
    } catch (e) {
    }
    // Pages can declare a non-system default (e.g. the client portal's
    // default_theme_mode) via window.LandingDefaultTheme.
    const fb = window.LandingDefaultTheme;
    return fb === 'dark' || fb === 'light' ? fb : 'system';
};
const applyMode = (mode) => {
    document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && mq.matches));
};
const writeMode = (mode) => {
    try { localStorage.setItem('theme', mode === 'system' ? '' : mode); } catch (e) {}
};

const cycleMode = () => {
    const next = ORDER[(ORDER.indexOf(readMode()) + 1) % ORDER.length];
    writeMode(next);
    applyMode(next);
    return next;
};

try {
    applyMode(readMode());
    mq.addEventListener?.('change', () => applyMode(readMode()));
} catch (e) {}

window.LandingTheme = {
    read: readMode,
    set: (mode) => { writeMode(mode); applyMode(mode); },
    cycle: cycleMode,
    isDark: () => document.documentElement.classList.contains('dark'),
};

// ---------- Animated counters ----------
// Only pure ASCII-digit values animate; Persian digits and mixed strings render as-is.
const faDigits = (n) => String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

const animateCounter = (el) => {
    const raw = (el.dataset.count || '').trim();
    const target = parseInt(raw, 10);
    if (!Number.isFinite(target) || String(target) !== raw || target <= 0 || target > 999999) {
        return;
    }
    const duration = 1400;
    const start = performance.now();
    const tick = (now) => {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = faDigits(Math.round(target * eased));
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
};

const initCounters = () => {
    const els = document.querySelectorAll('[data-count]');
    if (!els.length) return;
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        els.forEach(animateCounter);
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });
    els.forEach((el) => io.observe(el));
};

// ---------- Header scroll state + progress ----------
const initHeaderScroll = () => {
    const header = document.getElementById('site-header');
    const bar = document.getElementById('scroll-progress');
    if (!header) return;
    let ticking = false;
    const update = () => {
        ticking = false;
        const y = window.scrollY;
        header.classList.toggle('is-scrolled', y > 12);
        if (bar) {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            bar.style.transform = `scaleX(${max > 0 ? Math.min(y / max, 1) : 0})`;
        }
    };
    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    };
    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
};

// ---------- Hero quick-booking widget ----------
// Server-rendered nearest slots hydrate this component. Choosing a service
// fetches live earliest slots for every online provider of that service (in
// rating order, computed server-side) and shows the 3 soonest slots.
window.LandingQuickBooking = (config) => ({
    services: Array.isArray(config.services) ? config.services : [],
    serviceId: config.initial_service_id ?? null,
    slots: Array.isArray(config.initial_slots) ? config.initial_slots : [],
    loading: false,
    error: '',
    requestId: 0,
    labels: config.labels || {},
    get currentService() {
        return this.services.find((s) => Number(s.id) === Number(this.serviceId)) || this.services[0] || null;
    },
    selectService(id) {
        const nextId = Number(id);
        if (Number(this.serviceId) === nextId) return;
        this.serviceId = nextId;
        this.load();
    },
    async fetchProviderSlots(service, provider) {
        const params = new URLSearchParams({
            provider_user_id: String(provider.id),
            days: '14',
            limit: '3',
        });
        const res = await fetch(`${service.earliest_url}?${params.toString()}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('request failed');
        const payload = await res.json();
        const data = Array.isArray(payload.data) ? payload.data : [];
        const separator = service.service_url.includes('?') ? '&' : '?';
        const url = `${service.service_url}${separator}provider=${encodeURIComponent(provider.id)}`;
        return data.map((slot) => {
            const localDate = String(slot.local_date || '');
            const start = this.faDigits(String(slot.start_time || ''));
            const end = slot.end_time ? ' تا ' + this.faDigits(String(slot.end_time)) : '';
            return {
                weekday_label: this.formatWeekday(localDate),
                date_label: this.formatDate(localDate),
                time_label: start + end,
                provider_name: provider.name || '',
                service_name: service.name || '',
                price_label: service.price_label || '',
                url,
            };
        });
    },
    async load() {
        const service = this.currentService;
        if (!service) return;
        const providers = Array.isArray(service.providers) ? service.providers : [];
        const requestId = ++this.requestId;
        this.loading = true;
        this.error = '';
        try {
            const results = await Promise.allSettled(
                providers.map((provider) => this.fetchProviderSlots(service, provider))
            );
            if (requestId !== this.requestId) return;
            const merged = [];
            let succeeded = 0;
            results.forEach((result) => {
                if (result.status === 'fulfilled') {
                    succeeded++;
                    merged.push(...result.value);
                }
            });
            if (providers.length > 0 && succeeded === 0) throw new Error('request failed');
            this.slots = merged.slice(0, 3);
        } catch (e) {
            if (requestId !== this.requestId) return;
            this.slots = [];
            this.error = this.labels.error || '';
        } finally {
            if (requestId === this.requestId) this.loading = false;
        }
    },
    retry() {
        this.load();
    },
    faDigits(value) {
        return String(value).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
    },
    formatWeekday(localDate) {
        try {
            const d = new Date(`${localDate}T12:00:00`);
            if (Number.isNaN(d.getTime())) return '';
            return new Intl.DateTimeFormat('fa-IR', { weekday: 'long' }).format(d);
        } catch (e) {
            return '';
        }
    },
    formatDate(localDate) {
        try {
            const d = new Date(`${localDate}T12:00:00`);
            if (Number.isNaN(d.getTime())) return localDate;
            return new Intl.DateTimeFormat('fa-IR', { calendar: 'persian', day: 'numeric', month: 'long', year: 'numeric' }).format(d);
        } catch (e) {
            return localDate;
        }
    },
});

const boot = () => {
    initCounters();
    initHeaderScroll();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}

Alpine.start();
