/* File: public/assets/js/ui.js */
(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());
  const WMS = (window.WMS = window.WMS || {});

  // ---- Notyf (toast) ----
  const notyf = window.Notyf
    ? new window.Notyf({
        duration: 4500,
        ripple: true,
        dismissible: true,
        position: { x: 'right', y: 'top' },
        types: [
          { type: 'success', background: '#059669' },
          { type: 'error', background: '#DC2626' },
        ],
      })
    : null;
  WMS.toast = (message, type = 'success') => {
    if (!notyf || !message) return false;
    notyf[type === 'error' ? 'error' : 'success'](message);
    return true;
  };

  // ---- Count-up angka ----
  WMS.countUp = (el, target) => {
    const final = Number(target).toLocaleString('id-ID');
    if (!window.gsap || reduce || !Number.isFinite(Number(target)) || Number(target) <= 0) {
      el.textContent = final;
      return;
    }
    const state = { v: 0 };
    el.textContent = '0';
    window.gsap.to(state, {
      v: Number(target), duration: 1.4, delay: 0.2, ease: 'expo.out',
      onUpdate: () => { el.textContent = Math.round(state.v).toLocaleString('id-ID'); },
      onComplete: () => { el.textContent = final; },
    });
  };

  ready(() => {
    if (window.lucide) window.lucide.createIcons({ attrs: { 'stroke-width': 1.5 } });
    if (window.Splitting && !reduce) window.Splitting({ by: 'words' });

    // ---- Flashdata server -> toast (alert tetap tampil kalau Notyf gagal dimuat) ----
    document.querySelectorAll('[data-flash-source] .alert').forEach((el) => {
      const items = [...el.querySelectorAll('li')].map((li) => li.textContent.trim()).filter(Boolean);
      const message = items.length ? items.join(' ') : el.textContent.replace(/\s+/g, ' ').trim();
      const type = el.classList.contains('alert-success') ? 'success' : 'error';
      if (message && WMS.toast(message, type)) el.remove();
    });

    // ---- Pesan dari app.js -> toast (error validasi form tetap inline) ----
    if (notyf) {
      new MutationObserver((mutations) => {
        mutations.forEach(({ target: el }) => {
          if (!(el instanceof HTMLElement)) return;
          const isGlobal = el.matches('[data-global-feedback]');
          const isPage = el.matches('[data-feedback]') && !el.closest('.modal');
          if ((!isGlobal && !isPage) || el.classList.contains('d-none')) return;
          const message = el.textContent.trim();
          const isError = el.classList.contains('alert-danger');
          if (!message || (isPage && isError)) return;
          WMS.toast(message, isError ? 'error' : 'success');
          el.classList.add('d-none');
        });
      }).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class'] });
    }

    // ---- Lenis smooth scroll ----
    if (window.Lenis && !reduce) {
      const lenis = new window.Lenis({
        duration: 1.1,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
      });
      WMS.lenis = lenis;
      if (window.gsap) {
        window.gsap.ticker.add((time) => lenis.raf(time * 1000));
        window.gsap.ticker.lagSmoothing(0);
        if (window.ScrollTrigger) lenis.on('scroll', window.ScrollTrigger.update);
      } else {
        const raf = (time) => { lenis.raf(time); requestAnimationFrame(raf); };
        requestAnimationFrame(raf);
      }
      // Jangan bentrok dengan kunci scroll modal Bootstrap
      document.addEventListener('show.bs.modal', () => lenis.stop());
      document.addEventListener('hidden.bs.modal', () => lenis.start());
    }

    // ---- Topbar: garis menebal saat scroll ----
    const bar = document.querySelector('.topbar');
    if (bar) {
      const update = () => bar.classList.toggle('is-scrolled', window.scrollY > 4);
      update();
      window.addEventListener('scroll', update, { passive: true });
    }

    // ---- GSAP: staggered entrance, count-up, reveal saat scroll ----
    if (window.gsap && !reduce) {
      const { gsap } = window;

      const stagger = document.querySelectorAll('[data-stagger] > *');
      if (stagger.length) {
        gsap.from(stagger, { y: 22, opacity: 0, duration: 0.9, ease: 'expo.out', stagger: 0.08, clearProps: 'transform,opacity' });
      }

      document.querySelectorAll('[data-count]').forEach((el) => WMS.countUp(el, el.dataset.count));

      if (window.ScrollTrigger) {
        gsap.registerPlugin(window.ScrollTrigger);
        document.querySelectorAll('[data-reveal]').forEach((el) => {
          gsap.from(el, {
            y: 26, opacity: 0, duration: 0.9, ease: 'expo.out', clearProps: 'transform,opacity',
            scrollTrigger: { trigger: el, start: 'top 92%', once: true },
          });
        });
      }
    }

    // ---- AutoAnimate: baris tabel masuk/keluar halus ----
    if (!reduce) {
      import('https://cdn.jsdelivr.net/npm/@formkit/auto-animate@0.8.2/+esm')
        .then((m) => document.querySelectorAll('[data-table-body]').forEach((el) => {
            if (!el.closest('[data-ui-page]')) m.default(el, { duration: 240 });
        }))
        .catch(() => {});
    }
  });
})();