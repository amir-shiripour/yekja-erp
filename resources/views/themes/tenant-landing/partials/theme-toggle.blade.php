{{--
    Theme toggle (system → light → dark), vanilla JS so it works on pages with or
    without Alpine/Livewire. Visual style matches the landing header toggle.
    window.LandingDefaultTheme ('dark'|'light') may declare a page-level default
    used when the visitor has no stored choice.
--}}
<button type="button" id="tenant-theme-toggle"
        aria-label="حالت نمایش" title="حالت نمایش"
        class="grid size-11 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow) transition-colors hover:text-gray-950 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-200 dark:hover:text-white">
    <svg data-tt-icon="light" class="hidden size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
    <svg data-tt-icon="dark" class="hidden size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
    <svg data-tt-icon="system" class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
</button>
<script>
(() => {
    const btn = document.getElementById('tenant-theme-toggle');
    if (!btn || btn.dataset.ttInit) return;
    btn.dataset.ttInit = '1';

    const mq = window.matchMedia('(prefers-color-scheme: dark)');
    const ORDER = ['system', 'light', 'dark'];
    const LABELS = { dark: 'تیره', light: 'روشن', system: 'خودکار' };
    const icons = {
        light: btn.querySelector('[data-tt-icon="light"]'),
        dark: btn.querySelector('[data-tt-icon="dark"]'),
        system: btn.querySelector('[data-tt-icon="system"]'),
    };

    // Explicit in-session choice; '' in storage means "no stored preference" so
    // window.LandingDefaultTheme (or 'system') applies. 'system' itself is stored
    // as '' because legacy readers treat any stored value as light/dark.
    let sessionMode = null;

    const stored = () => {
        try {
            const t = localStorage.getItem('theme');
            return t === 'dark' || t === 'light' ? t : null;
        } catch (e) { return null; }
    };
    const read = () => sessionMode || stored() || (() => {
        const fb = window.LandingDefaultTheme;
        return fb === 'dark' || fb === 'light' ? fb : 'system';
    })();
    const apply = (mode) => {
        document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && mq.matches));
    };
    const paint = (mode = read()) => {
        for (const key of ORDER) {
            icons[key]?.classList.toggle('hidden', key !== mode);
        }
        const label = 'حالت نمایش: ' + (LABELS[mode] || LABELS.system);
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
    };

    btn.addEventListener('click', () => {
        const next = ORDER[(ORDER.indexOf(read()) + 1) % ORDER.length];
        sessionMode = next;
        try { localStorage.setItem('theme', next === 'system' ? '' : next); } catch (e) {}
        apply(next);
        paint(next);
    });

    mq.addEventListener?.('change', () => { if (read() === 'system') apply('system'); });
    paint();
})();
</script>
