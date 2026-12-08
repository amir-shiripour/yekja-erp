/* ==========================================================================
   YEKJA.APP — SHARED INTERACTIVE CONTROLLER (V2.1)
   ========================================================================== */
(function () {
  const savedTheme = localStorage.getItem('yekja_theme') || 'light';
  document.documentElement.setAttribute('data-theme', savedTheme);

  window.toggleYekjaTheme = function () {
    const current = document.documentElement.getAttribute('data-theme') || 'light';
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('yekja_theme', next);
    syncThemeLabels(next);
  };

  function syncThemeLabels(theme) {
    document.querySelectorAll('[data-theme-label]').forEach(function (el) {
      el.textContent = theme === 'dark' ? 'حالت روز' : 'حالت شب';
    });
  }

  window.toggleMobileDrawer = function (forceOpen) {
    const drawer = document.getElementById('mobileDrawer');
    const backdrop = document.getElementById('mobileBackdrop');
    if (!drawer || !backdrop) return;
    const isOpen = drawer.classList.contains('open');
    const open = typeof forceOpen === 'boolean' ? forceOpen : !isOpen;
    drawer.classList.toggle('open', open);
    backdrop.classList.toggle('open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  };

  window.toggleOktoAssistant = function () {
    const card = document.getElementById('oktoFabCard');
    if (card) card.classList.toggle('open');
  };

  document.addEventListener('DOMContentLoaded', function () {
    syncThemeLabels(savedTheme);

    // Subtle hairline border on header scroll
    const header = document.querySelector('.site-header');
    if (header) {
      const onScroll = function () {
        header.classList.toggle('scrolled', window.scrollY > 12);
      };
      onScroll();
      window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Scroll reveal
    const reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
      const obs = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('visible');
              obs.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.1 }
      );
      reveals.forEach(function (el) { obs.observe(el); });
    } else {
      reveals.forEach(function (el) { el.classList.add('visible'); });
    }

    // Subtle mouse parallax ONLY for transparent Okto cutout layer
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reducedMotion) {
      document.querySelectorAll('[data-okto-parallax]').forEach(function (wrap) {
        const target = wrap.querySelector('[data-parallax-target]');
        if (!target) return;
        wrap.addEventListener('mousemove', function (e) {
          const r = wrap.getBoundingClientRect();
          const dx = ((e.clientX - r.left) / r.width - 0.5) * 14;
          const dy = ((e.clientY - r.top) / r.height - 0.5) * 10;
          target.style.transform = 'translate3d(' + dx.toFixed(1) + 'px,' + dy.toFixed(1) + 'px,0)';
        });
        wrap.addEventListener('mouseleave', function () {
          target.style.transform = 'translate3d(0,0,0)';
        });
      });
    }
  });
})();
