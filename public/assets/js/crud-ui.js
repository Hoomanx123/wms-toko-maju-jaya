/* File: public/assets/js/crud-ui.js
   Hanya mendekorasi tampilan hasil render app.js (badge, tombol ikon, avatar, pagination).
   Tidak mengubah logika, endpoint, atau atribut data-* yang dipakai app.js. */
(() => {
  const root = document.querySelector('[data-ui-page]');
  if (!root) return;

  const page = root.dataset.uiPage;
  const body = root.querySelector('[data-table-body]');
  const pager = root.querySelector('[data-pagination]');

  const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  })[c]);
  const icons = () => { if (window.lucide) window.lucide.createIcons({ attrs: { 'stroke-width': 1.5 } }); };

  // ---- Tombol aksi: teks -> icon button + tooltip (elemen, data-action, data-id tetap) ----
  const ACTIONS = { edit: ['square-pen', 'Edit'], delete: ['trash-2', 'Hapus'] };
  function decorateActions(scope) {
    scope.querySelectorAll('button[data-action="edit"], button[data-action="delete"]').forEach((btn) => {
      if (btn.dataset.uiDone) return;
      btn.dataset.uiDone = '1';
      const [icon, label] = ACTIONS[btn.dataset.action];
      btn.className = `icon-btn${btn.dataset.action === 'delete' ? ' icon-btn-danger' : ''}`;
      btn.setAttribute('aria-label', label);
      btn.dataset.tip = label;
      btn.innerHTML = `<i data-lucide="${icon}"></i>`;
    });
  }

  // ---- Per halaman ----
  function decorateItemRow(tr) {
    const td = tr.children;
    if (td.length < 10) return;
    [1, 6, 7, 8, 9].forEach((i) => td[i].classList.add('num'));
    td[2].classList.add('fw-medium');
    const stock = Number(td[6].textContent);
    const min = Number(td[7].textContent);
    if (Number.isFinite(stock) && Number.isFinite(min)) {
      const low = stock <= min;
      td[6].innerHTML = `<span class="pill ${low ? 'pill-low pill-pulse' : 'pill-ok'}"><span class="num">${stock}</span>${low ? ' Menipis' : ''}</span>`;
    }
  }

  function decorateTransactionRow(tr) {
    const td = tr.children;
    if (td.length < 6) return;
    td[0].classList.add('num');
    td[1].querySelector('small')?.classList.add('num');
    const badge = td[2].querySelector('.badge');
    if (badge) {
      const isIn = badge.classList.contains('text-bg-success');
      badge.className = `pill pill-pulse ${isIn ? 'pill-in' : 'pill-out'}`;
    }
    const m = td[3].textContent.trim().match(/^(\S+)\s*(.*)$/);
    if (m) td[3].innerHTML = `<span class="num fw-medium">${esc(m[1])}</span> <span class="text-muted">${esc(m[2])}</span>`;
  }

  function decorateMasterRow(tr) {
    const td = tr.children;
    if (td.length < 5) return;
    td[1].classList.add('fw-medium');
    const countIndex = page === 'categories' ? 3 : 4;
    const cell = td[countIndex];
    if (cell) cell.innerHTML = `<span class="count-pill num">${esc(cell.textContent.trim())}</span>`;
  }

  function decorateUserRow(tr) {
    const td = tr.children;
    if (td.length < 6) return;
    const select = td[3].querySelector('.user-role');
    const role = select ? select.value : 'staff';
    const name = td[1].textContent.trim();
    const initial = (Array.from(name)[0] || '?').toUpperCase();
    td[1].innerHTML = `<div class="user-cell"><span class="avatar avatar-${role === 'admin' ? 'admin' : 'staff'}" data-avatar>${esc(initial)}</span><span class="fw-medium">${esc(name)}</span></div>`;
    td[2].classList.add('text-muted');
    td[4].classList.add('num');
    if (select) select.dataset.role = role;
    const you = td[5].querySelector('.text-muted');
    if (you) you.className = 'pill pill-ok';
  }

  const rowDecorators = {
    items: decorateItemRow,
    transactions: decorateTransactionRow,
    categories: decorateMasterRow,
    suppliers: decorateMasterRow,
    users: decorateUserRow,
  };

  function decorateBody() {
    if (!body) return;
    const decorateRow = rowDecorators[page];
    body.querySelectorAll('tr').forEach((tr) => {
      if (tr.dataset.uiRow) return;
      tr.dataset.uiRow = '1';
      if (decorateRow) decorateRow(tr);
    });
    decorateActions(body);
    icons();
  }

  // Avatar ikut berubah warna saat role diganti
  root.addEventListener('change', (event) => {
    const select = event.target.closest('.user-role');
    if (!select) return;
    select.dataset.role = select.value;
    const avatar = select.closest('tr')?.querySelector('[data-avatar]');
    if (avatar) avatar.className = `avatar avatar-${select.value === 'admin' ? 'admin' : 'staff'}`;
  });

  // ---- Ringkasan jumlah data di header (dibaca dari teks pagination app.js) ----
  const totalEl = root.querySelector('[data-total]');
  let lastTotal = null;
  function setTotal(n) {
    if (!totalEl || n === lastTotal) return;
    const first = lastTotal === null;
    lastTotal = n;
    if (first && window.WMS && window.WMS.countUp) window.WMS.countUp(totalEl, n);
    else totalEl.textContent = n.toLocaleString('id-ID');
  }

  function decoratePager() {
    if (!pager) return;
    pager.querySelectorAll('button[data-page]').forEach((btn) => {
      if (btn.dataset.uiDone) return;
      btn.dataset.uiDone = '1';
      const prev = /sebelum/i.test(btn.textContent);
      btn.className = 'pager-btn';
      btn.innerHTML = prev
        ? '<i data-lucide="chevron-left"></i><span>Sebelumnya</span>'
        : '<span>Berikutnya</span><i data-lucide="chevron-right"></i>';
    });
    const summary = pager.querySelector('.text-muted');
    const m = summary && summary.textContent.match(/(\d+)\s+data/);
    if (m) setTotal(Number(m[1]));
    icons();
  }

  if (body) new MutationObserver(decorateBody).observe(body, { childList: true });
  if (pager) new MutationObserver(decoratePager).observe(pager, { childList: true });
  decorateBody();
  decoratePager();
})();