(() => {
    const root = document.querySelector('[data-ui-page]');
    const baseUrl = document.querySelector('meta[name="app-base-url"]')?.content;

    function url(path) {
        return new URL(path.replace(/^\//, ''), baseUrl).toString();
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        })[char]);
    }

    function showFeedback(message, isError = false, target = root) {
        const element = target?.querySelector('[data-feedback]') || document.querySelector('[data-global-feedback]');
        if (!element) return;
        element.textContent = message;
        element.classList.remove('d-none', 'alert-success', 'alert-danger');
        element.classList.add(isError ? 'alert-danger' : 'alert-success');
    }

    function hideFeedback(target = root) {
        const element = target?.querySelector('[data-feedback]');
        if (element) element.classList.add('d-none');
    }

    async function request(path, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');
        let body = options.body;

        if (body && typeof body === 'object' && !(body instanceof FormData)) {
            headers.set('Content-Type', 'application/json');
            body = JSON.stringify(body);
        }

        if (method !== 'GET' && method !== 'HEAD') {
            const csrfResponse = await fetch(url('csrf'), {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            const csrfPayload = await csrfResponse.json();
            if (!csrfResponse.ok || csrfPayload.status !== 'success') {
                throw new Error('Token keamanan tidak dapat diperoleh. Muat ulang halaman dan coba lagi.');
            }
            headers.set(csrfPayload.data.header, csrfPayload.data.token);
        }

        const response = await fetch(url(path), {
            ...options,
            method,
            headers,
            body,
            credentials: 'same-origin',
        });
        const payload = await response.json();

        if (!response.ok || payload.status !== 'success') {
            const details = payload.errors && typeof payload.errors === 'object'
                ? Object.values(payload.errors).filter(Boolean).join(' ')
                : '';
            throw new Error(details || payload.message || `Permintaan gagal (${response.status}).`);
        }

        return payload;
    }

    function queryString(values) {
        const params = new URLSearchParams();
        Object.entries(values).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) params.set(key, value);
        });
        return params.toString();
    }

    function renderPagination(pagination, page, reload) {
        const container = root.querySelector('[data-pagination]');
        if (!container) return;
        const count = Number(pagination?.page_count || 0);
        const total = Number(pagination?.total || 0);
        const current = Number(pagination?.page || page || 1);
        container.innerHTML = `
            <span class="text-muted small">${total} data · Halaman ${count ? current : 0} dari ${count}</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-page="${current - 1}" ${current <= 1 ? 'disabled' : ''}>Sebelumnya</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-page="${current + 1}" ${!count || current >= count ? 'disabled' : ''}>Berikutnya</button>`;
        container.querySelectorAll('[data-page]').forEach((button) => {
            button.addEventListener('click', () => reload(Number(button.dataset.page)));
        });
    }

    function renderEmptyRow(message, colspan) {
        return `<tr><td colspan="${colspan}" class="text-center text-muted py-4">${escapeHtml(message)}</td></tr>`;
    }

    const state = { page: 1, query: '', categoryId: '', type: '', dateFrom: '', dateTo: '', role: '', currentUserId: 0 };
    let searchTimer;

    async function loadItems(page = state.page) {
        state.page = page;
        hideFeedback();
        const query = queryString({ q: state.query, category_id: state.categoryId, page });
        try {
            const response = await request(`items?${query}`);
            const { items, pagination } = response.data;
            const body = root.querySelector('[data-table-body]');
            const isAdmin = root.dataset.isAdmin === 'true';
            body.innerHTML = items.length ? items.map((item, index) => `
                <tr>
                    <td>${(pagination.page - 1) * pagination.per_page + index + 1}</td>
                    <td>${escapeHtml(item.code)}</td>
                    <td>${escapeHtml(item.name)}</td>
                    <td>${escapeHtml(item.category_name)}</td>
                    <td>${escapeHtml(item.supplier_name)}</td>
                    <td>${escapeHtml(item.unit)}</td>
                    <td class="${Number(item.stock) <= Number(item.min_stock) ? 'text-danger fw-bold' : ''}">${escapeHtml(item.stock)}</td>
                    <td>${escapeHtml(item.min_stock)}</td>
                    <td>${money(item.purchase_price)}</td>
                    <td>${money(item.selling_price)}</td>
                    ${isAdmin ? `<td class="text-nowrap">
                        <button class="btn btn-sm btn-outline-secondary" data-action="edit" data-id="${item.id}">Edit</button>
                        <button class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${item.id}">Hapus</button>
                    </td>` : ''}
                </tr>`).join('') : renderEmptyRow('Belum ada data barang.', isAdmin ? 11 : 10);
            renderPagination(pagination, page, loadItems);
        } catch (error) {
            showFeedback(error.message, true);
        }
    }

    function money(value) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0));
    }

    async function loadCategoryFilter() {
        const select = root.querySelector('[data-category-filter]');
        if (!select) return;
        const response = await request('categories/options');
        response.data.forEach((category) => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            select.append(option);
        });
    }

    async function loadTransactions(page = state.page) {
        state.page = page;
        hideFeedback();
        const query = queryString({
            type: state.type,
            date_from: state.dateFrom,
            date_to: state.dateTo,
            page,
        });
        try {
            const response = await request(`transactions?${query}`);
            const { transactions, pagination } = response.data;
            const body = root.querySelector('[data-table-body]');
            body.innerHTML = transactions.length ? transactions.map((transaction) => `
                <tr>
                    <td>${escapeHtml(transaction.transaction_date)}</td>
                    <td>${escapeHtml(transaction.item_name)} <small class="text-muted">${escapeHtml(transaction.item_code)}</small></td>
                    <td><span class="badge ${transaction.type === 'in' ? 'text-bg-success' : 'text-bg-warning'}">${escapeHtml(transaction.type_label)}</span></td>
                    <td>${escapeHtml(transaction.quantity)} ${escapeHtml(transaction.unit)}</td>
                    <td>${escapeHtml(transaction.user_name)}</td>
                    <td>${escapeHtml(transaction.notes || '-')}</td>
                </tr>`).join('') : renderEmptyRow('Belum ada riwayat transaksi.', 6);
            renderPagination(pagination, page, loadTransactions);
        } catch (error) {
            showFeedback(error.message, true);
        }
    }

    async function loadTransactionItems() {
        const select = root.querySelector('[name="item_id"]');
        const response = await request('transactions/items');
        response.data.forEach((item) => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = `${item.code} — ${item.name} (stok: ${item.stock} ${item.unit})`;
            select.append(option);
        });
    }

    const masterConfig = {
        categories: {
            endpoint: 'categories',
            fields: [
                { name: 'name', label: 'Nama kategori', required: true, max: 100 },
                { name: 'description', label: 'Keterangan', type: 'textarea', max: 255 },
            ],
            columns: 5,
            row: (item, index) => `<tr><td>${index}</td><td>${escapeHtml(item.name)}</td><td>${escapeHtml(item.description || '-')}</td><td>${escapeHtml(item.item_count)}</td>${masterActions(item.id)}</tr>`,
        },
        suppliers: {
            endpoint: 'suppliers',
            fields: [
                { name: 'name', label: 'Nama supplier', required: true, max: 100 },
                { name: 'phone', label: 'Telepon', max: 20 },
                { name: 'address', label: 'Alamat', type: 'textarea', max: 255 },
            ],
            columns: 6,
            row: (item, index) => `<tr><td>${index}</td><td>${escapeHtml(item.name)}</td><td>${escapeHtml(item.phone || '-')}</td><td>${escapeHtml(item.address || '-')}</td><td>${escapeHtml(item.item_count)}</td>${masterActions(item.id)}</tr>`,
        },
    };

    function masterActions(id) {
        return `<td class="text-nowrap">
            <button class="btn btn-sm btn-outline-secondary" data-action="edit" data-id="${id}">Edit</button>
            <button class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${id}">Hapus</button>
        </td>`;
    }

    async function loadMaster(page = state.page) {
        state.page = page;
        hideFeedback();
        const config = masterConfig[root.dataset.uiPage];
        const query = queryString({ q: state.query, page });
        try {
            const response = await request(`${config.endpoint}?${query}`);
            const { items, pagination } = response.data;
            root.querySelector('[data-table-body]').innerHTML = items.length
                ? items.map((item, index) => config.row(item, (pagination.page - 1) * pagination.per_page + index + 1)).join('')
                : renderEmptyRow('Belum ada data.', config.columns);
            renderPagination(pagination, page, loadMaster);
        } catch (error) {
            showFeedback(error.message, true);
        }
    }

    async function loadUsers(page = state.page) {
        state.page = page;
        hideFeedback();
        const query = queryString({ q: state.query, role: state.role, page });
        try {
            const response = await request(`users?${query}`);
            const { items, pagination } = response.data;
            root.querySelector('[data-table-body]').innerHTML = items.length ? items.map((user, index) => `
                <tr>
                    <td>${(pagination.page - 1) * pagination.per_page + index + 1}</td>
                    <td>${escapeHtml(user.name)}</td>
                    <td>${escapeHtml(user.email)}</td>
                    <td>
                        <select class="form-select form-select-sm user-role" data-id="${user.id}" aria-label="Role ${escapeHtml(user.name)}" ${Number(user.id) === state.currentUserId ? 'disabled' : ''}>
                            <option value="admin" ${user.role === 'admin' ? 'selected' : ''}>Admin</option>
                            <option value="staff" ${user.role === 'staff' ? 'selected' : ''}>Staff</option>
                        </select>
                    </td>
                    <td>${escapeHtml(user.created_at || '-')}</td>
                    <td>${Number(user.id) === state.currentUserId ? '<span class="text-muted">Akun Anda</span>' : `<button class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${user.id}">Hapus</button>`}</td>
                </tr>`).join('') : renderEmptyRow('Belum ada pengguna.', 6);
            renderPagination(pagination, page, loadUsers);
        } catch (error) {
            showFeedback(error.message, true);
        }
    }

    async function optionsFor(path, selected) {
        const response = await request(path);
        return response.data.map((option) => `
            <option value="${escapeHtml(option.id)}" ${String(option.id) === String(selected ?? '') ? 'selected' : ''}>
                ${escapeHtml(option.name)}
            </option>`).join('');
    }

    function fieldMarkup(field, value = '', options = '') {
        const id = `edit-${field.name}`;
        const required = field.required ? 'required' : '';
        const max = field.max ? `maxlength="${field.max}"` : '';
        const safeValue = escapeHtml(value ?? '');
        if (field.type === 'select') {
            return `<div class="mb-3"><label class="form-label" for="${id}">${escapeHtml(field.label)}</label>
                <select class="form-select" id="${id}" name="${field.name}" required>${options}</select></div>`;
        }
        if (field.type === 'textarea') {
            return `<div class="mb-3"><label class="form-label" for="${id}">${escapeHtml(field.label)}</label>
                <textarea class="form-control" id="${id}" name="${field.name}" rows="2" ${max} ${required}>${safeValue}</textarea></div>`;
        }
        return `<div class="mb-3"><label class="form-label" for="${id}">${escapeHtml(field.label)}</label>
            <input class="form-control" id="${id}" name="${field.name}" type="${field.type || 'text'}" value="${safeValue}" ${field.min !== undefined ? `min="${field.min}"` : ''} ${field.step ? `step="${field.step}"` : ''} ${max} ${required}></div>`;
    }

    async function openEditor(resource, record = null) {
        const modalRoot = root.querySelector('[data-modal-root]');
        const isNew = record === null;
        let fields;
        let title;

        if (resource === 'items') {
            title = isNew ? 'Tambah Barang' : 'Ubah Barang';
            fields = [
                { name: 'code', label: 'Kode barang', required: true, max: 30 },
                { name: 'name', label: 'Nama barang', required: true, max: 150 },
                { name: 'category_id', label: 'Kategori', type: 'select', required: true },
                { name: 'supplier_id', label: 'Supplier', type: 'select', required: true },
                { name: 'unit', label: 'Satuan', required: true, max: 20 },
                ...(isNew ? [{ name: 'stock', label: 'Stok awal', type: 'number', required: true, min: 0, step: 1 }] : []),
                { name: 'min_stock', label: 'Stok minimum', type: 'number', required: true, min: 0, step: 1 },
                { name: 'purchase_price', label: 'Harga beli', type: 'number', required: true, min: 0, step: '0.01' },
                { name: 'selling_price', label: 'Harga jual', type: 'number', required: true, min: 0, step: '0.01' },
            ];
        } else {
            const config = masterConfig[resource];
            title = `${isNew ? 'Tambah' : 'Ubah'} ${resource === 'categories' ? 'Kategori' : 'Supplier'}`;
            fields = config.fields;
        }

        let controls = '';
        for (const field of fields) {
            let options = '';
            if (field.name === 'category_id') {
                options = `<option value="">Pilih kategori</option>${await optionsFor('categories/options', record?.category_id)}`;
            } else if (field.name === 'supplier_id') {
                options = `<option value="">Pilih supplier</option>${await optionsFor('suppliers/options', record?.supplier_id)}`;
            }
            controls += fieldMarkup(field, record?.[field.name] ?? (field.name === 'stock' ? 0 : ''), options);
        }

        modalRoot.innerHTML = `
            <div class="modal fade" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-scrollable">
                    <div class="modal-content">
                        <form data-resource-form data-resource="${resource}" data-id="${record?.id ?? ''}">
                            <div class="modal-header"><h2 class="modal-title fs-5">${escapeHtml(title)}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                            <div class="modal-body"><div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>${controls}</div>
                            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary-ui">Simpan</button></div>
                        </form>
                    </div>
                </div>
            </div>`;
        bootstrap.Modal.getOrCreateInstance(modalRoot.querySelector('.modal')).show();
    }

    function today() {
        const date = new Date();
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    }

    async function handleDelete(id) {
        const page = root.dataset.uiPage;
        const endpoint = page === 'items' ? 'items' : page === 'users' ? 'users' : masterConfig[page].endpoint;
        const label = page === 'items' ? 'barang' : page === 'users' ? 'pengguna' : page === 'categories' ? 'kategori' : 'supplier';
        if (!window.confirm(`Hapus ${label} ini?`)) return;
        try {
            const response = await request(`${endpoint}/${id}/delete`, { method: 'POST' });
            await reloadCurrent();
            showFeedback(response.message || `${label} berhasil dihapus.`);
        } catch (error) {
            showFeedback(error.message, true);
        }
    }

    async function reloadCurrent() {
        if (root.dataset.uiPage === 'items') return loadItems();
        if (root.dataset.uiPage === 'transactions') return loadTransactions();
        if (root.dataset.uiPage === 'users') return loadUsers();
        return loadMaster();
    }

    if (!root || !baseUrl) {
        document.querySelectorAll('[data-api-logout]').forEach((form) => {
            form.addEventListener('submit', logout);
        });
        return;
    }

    async function logout(event) {
        event.preventDefault();
        try {
            await request('logout', { method: 'POST' });
            window.location.assign(url('login'));
        } catch (error) {
            showFeedback(error.message, true);
        }
    }

    document.querySelectorAll('[data-api-logout]').forEach((form) => {
        form.addEventListener('submit', logout);
    });

    root.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const action = button.dataset.action;
        const page = root.dataset.uiPage;

        if (action === 'add') {
            hideFeedback();
            try {
                await openEditor(page);
            } catch (error) {
                showFeedback(error.message, true);
            }
        } else if (action === 'edit') {
            try {
                const endpoint = page === 'items' ? 'items' : masterConfig[page].endpoint;
                const response = await request(`${endpoint}/${button.dataset.id}`);
                const record = response.data.item || response.data;
                await openEditor(page, record);
            } catch (error) {
                showFeedback(error.message, true);
            }
        } else if (action === 'delete') {
            await handleDelete(button.dataset.id);
        }
    });

    root.addEventListener('submit', async (event) => {
        const form = event.target;
        if (form.matches('[data-transaction-form]')) {
            event.preventDefault();
            hideFeedback();
            try {
                const payload = Object.fromEntries(new FormData(form).entries());
                payload.item_id = Number(payload.item_id);
                payload.quantity = Number(payload.quantity);
                const response = await request('transactions', { method: 'POST', body: payload });
                form.reset();
                form.elements.transaction_date.value = today();
                await loadTransactions(1);
                showFeedback(response.message || 'Transaksi berhasil disimpan.');
            } catch (error) {
                showFeedback(error.message, true);
            }
            return;
        }

        if (form.matches('[data-resource-form]')) {
            event.preventDefault();
            const resource = form.dataset.resource;
            const id = form.dataset.id;
            const endpoint = resource === 'items' ? 'items' : masterConfig[resource].endpoint;
            const payload = Object.fromEntries(new FormData(form).entries());
            for (const key of ['category_id', 'supplier_id', 'stock', 'min_stock']) {
                if (payload[key] !== undefined) payload[key] = Number(payload[key]);
            }
            try {
                const path = id ? `${endpoint}/${id}/update` : endpoint;
                const response = await request(path, { method: 'POST', body: payload });
                bootstrap.Modal.getInstance(form.closest('.modal')).hide();
                await reloadCurrent();
                showFeedback(response.message || 'Data berhasil disimpan.');
            } catch (error) {
                showFeedback(error.message, true, form.closest('.modal'));
            }
        }
    });

    root.addEventListener('change', async (event) => {
        const target = event.target;
        if (target.matches('[data-category-filter]')) {
            state.categoryId = target.value;
            await loadItems(1);
        } else if (target.matches('[data-filter="type"]')) {
            state.type = target.value;
            await loadTransactions(1);
        } else if (target.matches('[data-filter="date_from"]')) {
            state.dateFrom = target.value;
            await loadTransactions(1);
        } else if (target.matches('[data-filter="date_to"]')) {
            state.dateTo = target.value;
            await loadTransactions(1);
        } else if (target.matches('[data-role-filter]')) {
            state.role = target.value;
            await loadUsers(1);
        } else if (target.matches('.user-role')) {
            try {
                const response = await request(`users/${target.dataset.id}/role`, {
                    method: 'POST',
                    body: { role: target.value },
                });
                showFeedback(response.message || 'Role pengguna berhasil diubah.');
            } catch (error) {
                await loadUsers();
                showFeedback(error.message, true);
            }
        }
    });

    root.querySelectorAll('[data-search]').forEach((input) => {
        input.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                state.query = input.value.trim();
                if (root.dataset.uiPage === 'items') loadItems(1);
                else if (root.dataset.uiPage === 'users') loadUsers(1);
                else loadMaster(1);
            }, 250);
        });
    });

    if (root.dataset.uiPage === 'items') {
        loadCategoryFilter().then(() => loadItems()).catch((error) => showFeedback(error.message, true));
    } else if (root.dataset.uiPage === 'transactions') {
        root.querySelector('[name="transaction_date"]').value = today();
        loadTransactionItems().then(loadTransactions).catch((error) => showFeedback(error.message, true));
    } else if (masterConfig[root.dataset.uiPage]) {
        loadMaster();
    } else if (root.dataset.uiPage === 'users') {
        request('me')
            .then((response) => {
                state.currentUserId = Number(response.data.user.id);
                return loadUsers();
            })
            .catch((error) => showFeedback(error.message, true));
    }
})();
