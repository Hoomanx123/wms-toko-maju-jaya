/* File: public/assets/js/page-fx.js
   Animasi halaman master data (Data Barang, Transaksi Stok, Kategori, Supplier, Kelola User)
   + dialog konfirmasi hapus. Hanya dekorasi: app.js, crud-ui.js, dan backend tidak diubah. */
(() => {
  const root = document.querySelector('[data-ui-page]');
  if (!root) return;

  const { gsap, Splitting, Atropos, lucide } = window;
  const page = root.dataset.uiPage;
  const body = root.querySelector('[data-table-body]');
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const icons = () => { if (lucide) lucide.createIcons({ attrs: { 'stroke-width': 1.5 } }); };

  /* ---------- 1. Kartu utama: tilt (form transaksi) + spotlight kursor ---------- */
  const formCard = root.querySelector('[data-transaction-form]')?.closest('.tw-rounded-xl');
  if (formCard && Atropos) {
    const wrap = document.createElement('div');
    wrap.className = 'atropos';
    wrap.innerHTML = '<div class="atropos-scale"><div class="atropos-rotate"><div class="atropos-inner"></div></div></div>';
    formCard.replaceWith(wrap);
    wrap.querySelector('.atropos-inner').append(formCard);
    if (window.matchMedia('(hover: hover)').matches) {
      Atropos({ el: wrap, rotateXMax: 4, rotateYMax: 4, activeOffset: 8, shadow: false, highlight: false });
    }
  }

  root.querySelectorAll('.tw-rounded-xl.tw-border').forEach((card) => {
    let raf = 0;
    card.classList.add('fx-card');
    card.addEventListener('pointermove', (e) => {
      if (raf) return;
      raf = requestAnimationFrame(() => {
        raf = 0;
        const r = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${e.clientX - r.left}px`);
        card.style.setProperty('--my', `${e.clientY - r.top}px`);
      });
    });
    card.addEventListener('pointerleave', () => {
      card.style.removeProperty('--mx');
      card.style.removeProperty('--my');
    });
  });

  /* ---------- 2. Transisi masuk halaman ---------- */
  const kids = [...root.children];
  if (gsap) {
    gsap.killTweensOf(kids);                 // buang stagger bawaan ui.js agar tidak dobel
    gsap.set(kids, { clearProps: 'all' });

    const title = root.querySelector('.page-heading');
    const chars = title && Splitting ? Splitting({ target: title, by: 'chars' })[0].chars : [];
    const headExtras = kids[0] ? [...kids[0].querySelectorAll('.page-sub, .btn')] : [];
    const targets = kids.slice(1)
      .filter((el) => !el.matches('[data-modal-root], .alert'))
      .flatMap((el) => (el.classList.contains('tw-grid') ? [...el.children] : [el]));

    const tl = gsap.timeline();
    if (chars.length) {
      tl.from(chars, { opacity: 0, y: '0.55em', duration: 0.3, ease: 'power3.out', stagger: 0.2 / chars.length, clearProps: 'transform,opacity' }, 0);
    }
    tl.from(headExtras, { opacity: 0, y: 8, duration: 0.3, ease: 'power3.out', stagger: 0.03, clearProps: 'transform,opacity' }, 0.1);
    // blur-to-sharp + slide-up dengan sedikit overshoot (pengecualian terdokumentasi di style.css)
    tl.fromTo(targets,
      { opacity: 0, y: 24, filter: 'blur(8px)' },
      { opacity: 1, y: 0, filter: 'blur(0px)', duration: 0.3, ease: 'back.out(1.4)', stagger: 0.03, clearProps: 'transform,opacity,filter' },
      0.12);
  }

  /* ---------- 3. Baris tabel: gelombang masuk, ikon, counter, flash ---------- */
  const skipFirst = page === 'transactions' ? 0 : 1;      // kolom "No" ikut bergeser, jangan dihitung
  const ARROW = {
    in: '<svg class="fx-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>',
    out: '<svg class="fx-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>',
  };
  let prevSigs = new Set();
  let firstRender = true;
  let pendingFlash = 0;

  root.addEventListener('submit', (e) => {
    if (e.target.matches('[data-resource-form], [data-transaction-form]')) pendingFlash = Date.now();
  });

  function countUp(el, target, i) {
    if (!gsap || !Number.isFinite(target) || target <= 0) return;
    const state = { v: 0 };
    el.textContent = '0';
    gsap.to(state, {
      v: target, duration: 0.3, delay: Math.min(i, 6) * 0.03 + 0.1, ease: 'power2.out',
      onUpdate: () => { el.textContent = Math.round(state.v).toLocaleString('id-ID'); },
      onComplete: () => { el.textContent = target.toLocaleString('id-ID'); },
    });
  }

  function enhanceRows() {
    if (!body) return;
    const rows = [...body.querySelectorAll(':scope > tr')];
    const dataRows = rows.filter((tr) => tr.children.length > 2);
    const sigs = dataRows.map((tr) => [...tr.children].slice(skipFirst).map((td) => td.textContent.replace(/\s+/g, ' ').trim()).join('|'));

    rows.forEach((tr, i) => tr.style.setProperty('--i', i));

    // Flash hanya setelah form simpan: baris baru / berubah dibanding render sebelumnya
    if (!firstRender && pendingFlash && Date.now() - pendingFlash < 15000) {
      let hit = dataRows.filter((_, idx) => !prevSigs.has(sigs[idx]));
      const last = dataRows[dataRows.length - 1];
      if (hit.length > 1 && hit.includes(last)) hit = hit.filter((tr) => tr !== last); // baris limpahan halaman
      if (hit.length) {
        pendingFlash = 0;
        hit.forEach((tr) => {
          tr.classList.add('fx-flash');
          setTimeout(() => tr.classList.remove('fx-flash'), 1400);
        });
      }
    }
    prevSigs = new Set(sigs);
    firstRender = false;

    dataRows.forEach((tr, i) => {
      if (page === 'transactions') {
        const badge = tr.children[2]?.querySelector('.pill, .badge');
        if (badge) {
          badge.classList.add('pill-has-arrow');
          if (!badge.querySelector('.fx-arrow')) {
            badge.insertAdjacentHTML('afterbegin', /^masuk/i.test(badge.textContent.trim()) ? ARROW.in : ARROW.out);
          }
        }
      }
      if ((page === 'categories' || page === 'suppliers') && !tr.dataset.fxRow) {
        const cell = tr.children[1];
        if (cell && !cell.querySelector('.fx-name')) {
          const text = cell.textContent.trim();
          cell.innerHTML = `<span class="fx-name"><i data-lucide="${page === 'categories' ? 'tags' : 'truck'}" class="fx-row-icon"></i><span>${esc(text)}</span></span>`;
        }
        const pill = tr.querySelector('.count-pill');
        if (pill) countUp(pill, Number(pill.textContent.replace(/\D/g, '')) || 0, i);
      }
      if (page === 'users') {
        const select = tr.querySelector('.user-role');
        if (select && !select.closest('.fx-role')) {
          const wrap = document.createElement('span');
          wrap.className = 'fx-role';
          wrap.dataset.role = select.value;
          select.replaceWith(wrap);
          wrap.append(select);
        }
      }
      tr.dataset.fxRow = '1';
    });
    icons();
  }
  if (body) {
    new MutationObserver(enhanceRows).observe(body, { childList: true });
    enhanceRows();
  }

  /* ---------- 4. Transaksi: filter jenis jadi pill yang meluncur ---------- */
  if (page === 'transactions') {
    const select = root.querySelector('[data-filter="type"]');
    const field = select?.closest('.field-wrap');
    if (select && field) {
      const seg = document.createElement('div');
      seg.className = 'seg fx-seg';
      seg.dataset.idx = '0';
      seg.setAttribute('role', 'group');
      seg.setAttribute('aria-label', 'Filter jenis transaksi');
      seg.innerHTML = '<span class="seg-thumb" aria-hidden="true"></span>'
        + [['', 'Semua'], ['in', 'Masuk'], ['out', 'Keluar']]
          .map(([v, l], i) => `<button type="button" class="${i === 0 ? 'is-active' : ''}" data-fx-type="${v}">${l}</button>`).join('');
      field.before(seg);
      field.hidden = true;                       // <select> asli tetap ada, dipakai app.js
      seg.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-fx-type]');
        if (!btn) return;
        const buttons = [...seg.querySelectorAll('[data-fx-type]')];
        buttons.forEach((b) => b.classList.toggle('is-active', b === btn));
        seg.dataset.idx = String(buttons.indexOf(btn));
        select.value = btn.dataset.fxType;
        select.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }
  }

  /* ---------- 5. Tombol: magnetic + tactile press ---------- */
  root.querySelectorAll('[data-transaction-form] button[type="submit"], .cta-btn[data-action="add"]').forEach((btn) => {
    btn.classList.add('fx-magnet');
    btn.addEventListener('pointermove', (e) => {
      const r = btn.getBoundingClientRect();
      const max = Math.min(6, r.width * 0.05);
      const dx = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
      const dy = (e.clientY - (r.top + r.height / 2)) / (r.height / 2);
      btn.style.setProperty('--tx', `${(dx * max).toFixed(2)}px`);
      btn.style.setProperty('--ty', `${(dy * max).toFixed(2)}px`);
    });
    btn.addEventListener('pointerleave', () => { btn.style.removeProperty('--tx'); btn.style.removeProperty('--ty'); });
  });
  root.addEventListener('pointerup', (e) => {
    const btn = e.target.closest('.fx-magnet, .icon-btn, .pager-btn');
    if (!btn) return;
    btn.classList.remove('fx-release');
    void btn.offsetWidth;
    btn.classList.add('fx-release');
  });
  root.addEventListener('animationend', (e) => {
    if (e.animationName === 'fxRelease' || e.animationName === 'fxPop') e.target.classList.remove('fx-release', 'is-confirm');
  });

  /* ---------- 6. Kelola User: umpan balik ubah role ---------- */
  root.addEventListener('change', (e) => {
    const select = e.target.closest('.user-role');
    const wrap = select?.closest('.fx-role');
    if (!wrap) return;
    wrap.dataset.role = select.value;
    wrap.classList.remove('is-confirm');
    void wrap.offsetWidth;
    wrap.classList.add('is-confirm');
  });

  /* ---------- 7. Dialog konfirmasi hapus (menggantikan confirm() bawaan browser) ---------- */
  const LABEL = { items: 'barang', users: 'pengguna', categories: 'kategori', suppliers: 'supplier' };
  let dialog = null;
  let modal = null;
  let pending = null;

  function settle(value) {
    const p = pending;
    pending = null;
    if (p) p.resolve(value);
  }

  function buildDialog() {
    dialog = document.createElement('div');
    dialog.className = 'modal fade fx-confirm';
    dialog.tabIndex = -1;
    dialog.setAttribute('aria-labelledby', 'fx-confirm-title');
    dialog.setAttribute('aria-hidden', 'true');
    dialog.innerHTML = `
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
          <div class="modal-body">
            <div class="fx-confirm-icon" data-fx-icon><i data-lucide="triangle-alert"></i></div>
            <h2 class="fx-confirm-title" id="fx-confirm-title">Hapus data ini?</h2>
            <p class="fx-confirm-text" data-fx-text></p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" data-fx-cancel>Batal</button>
            <button type="button" class="btn btn-danger" data-fx-ok disabled>Hapus</button>
          </div>
        </div>
      </div>`;
    document.body.append(dialog);
    icons();
    modal = window.bootstrap.Modal.getOrCreateInstance(dialog);

    const icon = dialog.querySelector('[data-fx-icon]');
    const ok = dialog.querySelector('[data-fx-ok]');
    let readyTimer = 0;
    const ready = () => { clearTimeout(readyTimer); ok.disabled = false; };

    icon.addEventListener('animationend', ready);
    ok.addEventListener('click', () => { settle(true); modal.hide(); });   // Esc/Batal tetap langsung aktif
    dialog.addEventListener('show.bs.modal', () => {
      ok.disabled = true;
      icon.classList.remove('is-shaking');
      void icon.offsetWidth;
      icon.classList.add('is-shaking');
      readyTimer = setTimeout(ready, 800);                                   // cadangan bila animasi tak jalan
    });
    dialog.addEventListener('shown.bs.modal', () => dialog.querySelector('[data-fx-cancel]').focus());
    dialog.addEventListener('hide.bs.modal', () => settle(false));
  }

  function confirmDelete(text) {
    if (!dialog) buildDialog();
    dialog.querySelector('[data-fx-text]').textContent = text;
    return new Promise((resolve) => {
      pending = { resolve };
      modal.show();
    });
  }

  // Cegat klik Hapus di fase capture, tampilkan dialog, lalu teruskan klik asli ke app.js.
  root.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action="delete"]');
    if (!btn || btn.dataset.fxConfirmed === '1' || !window.bootstrap) return;
    e.preventDefault();
    e.stopImmediatePropagation();

    const tr = btn.closest('tr');
    const name = tr?.querySelector('.fw-medium')?.textContent.trim() || '';
    const text = `Hapus ${LABEL[page] || 'data'}${name ? ` “${name}”` : ''}? Tindakan ini tidak dapat dibatalkan.`;

    confirmDelete(text).then((yes) => {
      if (!yes) return;
      const original = window.confirm;
      window.confirm = () => true;               // app.js memanggil confirm() sinkron di awal handleDelete
      btn.dataset.fxConfirmed = '1';
      try { btn.click(); } finally { window.confirm = original; delete btn.dataset.fxConfirmed; }
    });
  }, true);
})();