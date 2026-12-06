/* File: public/assets/js/dashboard.js
   Hanya membaca API JSON yang sudah ada (GET /transactions). Tidak ada perubahan backend. */
(() => {
  const root = document.querySelector('[data-dashboard]');
  if (!root) return;

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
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

  async function getJson(path, params = {}) {
    const url = new URL(path, baseUrl);
    Object.entries(params).forEach(([k, v]) => { if (v != null) url.searchParams.set(k, v); });
    const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const payload = await response.json();
    if (!response.ok || payload.status !== 'success') throw new Error(payload.message || 'Gagal memuat data.');
    return payload.data;
  }

  // ---- 3D tilt (Atropos) pada kartu KPI ----
  if (window.Atropos && !reduce && !window.matchMedia('(hover: none)').matches) {
    root.querySelectorAll('.atropos').forEach((el) => {
      window.Atropos({ el, rotateXMax: 6, rotateYMax: 6, activeOffset: 14, shadow: false, highlight: false });
    });
  }

  // ---- KPI stok masuk/keluar hari ini ----
  const kpiIn = root.querySelector('[data-kpi="in"]');
  const kpiOut = root.querySelector('[data-kpi="out"]');
  const setKpi = (el, value) => {
    el.classList.remove('is-loading');
    el.dataset.count = value;
    window.WMS?.countUp ? window.WMS.countUp(el, value) : (el.textContent = Number(value).toLocaleString('id-ID'));
  };
  const failKpi = (el) => { el.classList.remove('is-loading'); el.textContent = '–'; };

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
    } catch (error) {
      if (kpiIn) failKpi(kpiIn);
      if (kpiOut) failKpi(kpiOut);
    }
  }

  // ---- Aktivitas transaksi terbaru ----
  const body = root.querySelector('[data-activity-body]');
  const chips = root.querySelectorAll('[data-activity-filter]');
  let rows = [];
  let filter = 'all';

  const rowHtml = (t) => {
    const isIn = t.type === 'in';
    return `<tr>
      <td class="num">${fmtDate(t.transaction_date)}</td>
      <td><div class="fw-medium">${esc(t.item_name)}</div><div class="text-muted num" style="font-size:12px">${esc(t.item_code)}</div></td>
      <td><span class="pill ${isIn ? 'pill-in' : 'pill-out'}">${esc(t.type_label || (isIn ? 'Masuk' : 'Keluar'))}</span></td>
      <td class="num">${isIn ? '+' : '−'}${esc(t.quantity)} <span class="text-muted">${esc(t.unit)}</span></td>
      <td>${esc(t.user_name)}</td>
    </tr>`;
  };

  const render = () => {
    if (!body) return;
    const list = filter === 'all' ? rows : rows.filter((t) => t.type === filter);
    body.innerHTML = list.length
      ? list.map(rowHtml).join('')
      : '<tr><td colspan="5" class="text-center py-5 activity-empty">Belum ada transaksi.</td></tr>';
  };

  chips.forEach((chip) => chip.addEventListener('click', () => {
    filter = chip.dataset.activityFilter;
    chips.forEach((c) => c.classList.toggle('is-active', c === chip));
    render();
  }));

  async function loadActivity() {
    if (!body) return;
    try {
      const data = await getJson('transactions', { page: 1 });
      rows = data.transactions || [];
      render();
    } catch (error) {
      body.innerHTML = `<tr><td colspan="5" class="text-center py-5 activity-empty">${esc(error.message)}</td></tr>`;
    }
  }

  loadToday();
  loadActivity();
})();