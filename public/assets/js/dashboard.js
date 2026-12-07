/* File: public/assets/js/dashboard.js
   Hanya membaca API JSON yang sudah ada (GET /transactions). Tidak ada perubahan backend. */
(() => {
  const root = document.querySelector('[data-dashboard]');
  if (!root) return;

  const reduce = false;
  const baseUrl = document.querySelector('meta[name="app-base-url"]')?.content;
  const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

  const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  })[c]);

  const pad = (n) => String(n).padStart(2, '0');
  const today = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; };
  const fmtDate = (iso) => {
    const [y, m, d] = String(iso).split('-');
    return m && MONTHS[Number(m) - 1] ? `${d} ${MONTHS[Number(m) - 1]} ${y}` : esc(iso);
  };
  const fmtNum = (n) => Number(n).toLocaleString('id-ID');

  async function getJson(path, params = {}) {
    const url = new URL(path, baseUrl);
    Object.entries(params).forEach(([k, v]) => { if (v != null) url.searchParams.set(k, v); });
    const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const payload = await response.json();
    if (!response.ok || payload.status !== 'success') throw new Error(payload.message || 'Gagal memuat data.');
    return payload.data;
  }

  // ---- 3D tilt (Atropos) pada panel ringkasan ----
  if (window.Atropos && !reduce && !window.matchMedia('(hover: none)').matches) {
    root.querySelectorAll('.atropos').forEach((el) => {
      window.Atropos({ el, rotateXMax: 6, rotateYMax: 6, activeOffset: 14, shadow: false, highlight: false });
    });
  }

  // ---- Sapaan & tanggal (jam perangkat pengguna) ----
  const greetEl = root.querySelector('[data-greeting]');
  const dateEl = root.querySelector('[data-today]');
  if (greetEl) {
    const h = new Date().getHours();
    const part = h < 11 ? 'pagi' : h < 15 ? 'siang' : h < 18 ? 'sore' : 'malam';
    const name = greetEl.dataset.name;
    greetEl.textContent = name ? `Selamat ${part}, ${name}` : `Selamat ${part}`;
  }
  if (dateEl) {
    dateEl.textContent = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());
  }

  // ---- Stok masuk/keluar hari ini + perbandingan ----
  const kpiIn = root.querySelector('[data-kpi="in"]');
  const kpiOut = root.querySelector('[data-kpi="out"]');
  const flowIn = root.querySelector('[data-flow-in]');
  const flowOut = root.querySelector('[data-flow-out]');
  const pctIn = root.querySelector('[data-flow-in-pct]');
  const pctOut = root.querySelector('[data-flow-out-pct]');

  const setKpi = (el, value) => {
    el.classList.remove('is-loading');
    el.dataset.count = value;
    window.WMS?.countUp ? window.WMS.countUp(el, value) : (el.textContent = fmtNum(value));
    // Kilatan singkat pada angka yang baru dimuat (dilewati bila pengguna memilih kurangi gerakan)
    const box = el.closest('.ledger-val');
    if (box && !reduce) {
      box.classList.remove('is-flash');
      void box.offsetWidth;
      box.classList.add('is-flash');
    }
  };
  const failKpi = (el) => { el.classList.remove('is-loading'); el.textContent = '–'; };

  const setFlow = (qtyIn, qtyOut) => {
    if (!flowIn || !flowOut) return;
    const total = qtyIn + qtyOut;
    const inPct = total > 0 ? Math.round((qtyIn / total) * 100) : 0;
    const outPct = total > 0 ? 100 - inPct : 0;
    requestAnimationFrame(() => {
      flowIn.style.setProperty('--p', inPct / 100);
      flowOut.style.setProperty('--p', outPct / 100);
    });
    if (pctIn) pctIn.textContent = `${inPct}%`;
    if (pctOut) pctOut.textContent = `${outPct}%`;
  };

  async function loadToday() {
    [kpiIn, kpiOut].forEach((el) => el && el.classList.add('is-loading'));
    try {
      const date = today();
      let page = 1;
      let pages = 1;
      let qtyIn = 0;
      let qtyOut = 0;
      do {
        const data = await getJson('transactions', { date_from: date, date_to: date, page });
        (data.transactions || []).forEach((t) => {
          const qty = Number(t.quantity) || 0;
          if (t.type === 'in') qtyIn += qty;
          else if (t.type === 'out') qtyOut += qty;
        });
        pages = data.pagination?.page_count || 1;
        page += 1;
      } while (page <= pages && page <= 25);
      if (kpiIn) setKpi(kpiIn, qtyIn);
      if (kpiOut) setKpi(kpiOut, qtyOut);
      setFlow(qtyIn, qtyOut);
    } catch (error) {
      if (kpiIn) failKpi(kpiIn);
      if (kpiOut) failKpi(kpiOut);
    }
  }

  // ---- Aktivitas transaksi terbaru ----
  const body = root.querySelector('[data-activity-body]');
  const seg = root.querySelector('[data-seg]');
  const chips = root.querySelectorAll('[data-activity-filter]');
  let rows = [];
  let filter = 'all';

  const rowHtml = (t) => {
    const isIn = t.type === 'in';
    const isToday = t.transaction_date === today();
    return `<tr>
      <td class="num">${fmtDate(t.transaction_date)}${isToday ? '<span class="act-today">Hari ini</span>' : ''}</td>
      <td><div class="fw-medium">${esc(t.item_name)}</div><div class="cell-sub num">${esc(t.item_code)}</div></td>
      <td><span class="pill ${isIn ? 'pill-in' : 'pill-out'}">${esc(t.type_label || (isIn ? 'Masuk' : 'Keluar'))}</span></td>
      <td><span class="act-qty ${isIn ? 'is-in' : ''}">${isIn ? '+' : '−'}${esc(t.quantity)}<small>${esc(t.unit)}</small></span></td>
      <td>${esc(t.user_name)}</td>
    </tr>`;
  };

  const emptyRow = (html) => `<tr><td colspan="5" class="activity-empty">${html}</td></tr>`;

  const render = () => {
    if (!body) return;
    const list = filter === 'all' ? rows : rows.filter((t) => t.type === filter);
    body.innerHTML = list.length
      ? list.map(rowHtml).join('')
      : emptyRow(rows.length
        ? 'Tidak ada transaksi dengan jenis ini.'
        : `Belum ada transaksi. <a href="${esc(baseUrl)}transactions/page">Catat transaksi pertama</a>.`);
  };

  chips.forEach((chip, index) => chip.addEventListener('click', () => {
    filter = chip.dataset.activityFilter;
    chips.forEach((c) => c.classList.toggle('is-active', c === chip));
    if (seg) seg.dataset.idx = String(index);
    render();
  }));

  async function loadActivity() {
    if (!body) return;
    try {
      const data = await getJson('transactions', { page: 1 });
      rows = data.transactions || [];
      render();
    } catch (error) {
      body.innerHTML = emptyRow(`${esc(error.message)} Coba muat ulang.`);
    }
  }

  // ---- Muat ulang manual ----
  const refresh = root.querySelector('[data-refresh]');
  if (refresh) {
    refresh.addEventListener('click', async () => {
      if (refresh.classList.contains('is-spinning')) return;
      refresh.classList.add('is-spinning');
      try {
        await Promise.all([loadToday(), loadActivity()]);
      } finally {
        setTimeout(() => refresh.classList.remove('is-spinning'), 400);
      }
    });
  }

  // ---- Efek tambahan: semuanya dilewati bila pengguna memilih "kurangi gerakan" ----
  if (!reduce) {
    // Sorotan cahaya mengikuti kursor di panel peringatan dan ringkasan
    if (window.matchMedia('(hover: hover)').matches) {
      root.querySelectorAll('.panel-alert, .ledger').forEach((panel) => {
        panel.addEventListener('pointermove', (e) => {
          const r = panel.getBoundingClientRect();
          panel.style.setProperty('--mx', `${e.clientX - r.left}px`);
          panel.style.setProperty('--my', `${e.clientY - r.top}px`);
        });
        panel.addEventListener('pointerleave', () => {
          panel.style.removeProperty('--mx');
          panel.style.removeProperty('--my');
        });
      });
    }
  }

  loadToday();
  loadActivity();
})();
