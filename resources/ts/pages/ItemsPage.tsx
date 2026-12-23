import { useCallback, useEffect, useMemo, useState, type FormEvent } from 'react';
import {
  ArrowLeftRight,
  Download,
  History,
  Package,
  Plus,
  RotateCcw,
  Search,
  SquarePen,
  Tags,
  Trash2,
  X,
} from 'lucide-react';
import { ConfirmDeleteModal } from '../components/ConfirmDeleteModal';
import { Modal } from '../components/Modal';
import { Pagination } from '../components/Pagination';
import { EmptyTableRow, SkeletonRows } from '../components/TableState';
import {
  ApiError,
  apiRequest,
  buildQuery,
  downloadCsv,
  formatDateId,
  formatMoney,
  formatNumber,
  showToast,
} from '../lib/api';
import { expiryPillClass, expiryStatusLabel } from '../lib/expiry';
import type {
  ItemAuditLog,
  ItemRecord,
  OptionItem,
  Pagination as PaginationData,
  TransactionDraft,
  TransactionRecord,
} from '../types';

interface ItemHistoryPayload {
  item: ItemRecord;
  transactions: TransactionRecord[];
  transactions_pagination?: PaginationData;
  audit_logs: ItemAuditLog[];
}

const AUDIT_FIELD_LABELS: Record<string, string> = {
  code: 'Kode',
  name: 'Nama',
  category_id: 'Kategori',
  supplier_id: 'Supplier',
  unit: 'Satuan',
  stock: 'Stok Awal',
  min_stock: 'Stok Minimum',
  purchase_price: 'Harga Beli',
  selling_price: 'Harga Jual',
  expired_at: 'Kadaluarsa',
};

interface ItemsPageProps {
  isAdmin: boolean;
  onStartTransaction: (draft: TransactionDraft) => void;
}

interface ItemsListPayload {
  items: ItemRecord[];
  pagination: PaginationData;
}

interface ItemFormState {
  code: string;
  name: string;
  category_id: string;
  supplier_id: string;
  unit: string;
  stock: string;
  min_stock: string;
  purchase_price: string;
  selling_price: string;
  expired_at: string;
}

const EMPTY_FORM: ItemFormState = {
  code: '',
  name: '',
  category_id: '',
  supplier_id: '',
  unit: '',
  stock: '0',
  min_stock: '0',
  purchase_price: '0',
  selling_price: '0',
  expired_at: '',
};

export function ItemsPage({ isAdmin, onStartTransaction }: ItemsPageProps) {
  const [items, setItems] = useState<ItemRecord[]>([]);
  const [pagination, setPagination] = useState<PaginationData | null>(null);
  const [categories, setCategories] = useState<OptionItem[]>([]);
  const [suppliers, setSuppliers] = useState<OptionItem[]>([]);
  const [page, setPage] = useState(1);
  const [queryInput, setQueryInput] = useState('');
  const [debouncedQuery, setDebouncedQuery] = useState('');
  const [categoryId, setCategoryId] = useState('');
  const [stockStatus, setStockStatus] = useState('');
  const [expiryStatus, setExpiryStatus] = useState('');
  const [sort, setSort] = useState('name_asc');
  const [loading, setLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const [historyOpen, setHistoryOpen] = useState(false);
  const [historyLoading, setHistoryLoading] = useState(false);
  const [historyItem, setHistoryItem] = useState<ItemRecord | null>(null);
  const [historyTx, setHistoryTx] = useState<TransactionRecord[]>([]);
  const [historyTxPagination, setHistoryTxPagination] = useState<PaginationData | null>(null);
  const [historyAudits, setHistoryAudits] = useState<ItemAuditLog[]>([]);
  const [historyTab, setHistoryTab] = useState<'stock' | 'audit'>('stock');

  const [editorOpen, setEditorOpen] = useState(false);
  const [editingItem, setEditingItem] = useState<ItemRecord | null>(null);
  const [form, setForm] = useState<ItemFormState>(EMPTY_FORM);
  const [formError, setFormError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const [deleteTarget, setDeleteTarget] = useState<ItemRecord | null>(null);
  const [deleting, setDeleting] = useState(false);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setDebouncedQuery(queryInput.trim());
      setPage(1);
    }, 250);
    return () => window.clearTimeout(timer);
  }, [queryInput]);

  useEffect(() => {
    apiRequest<OptionItem[]>('categories/options')
      .then((res) => setCategories(res.data || []))
      .catch(() => {});
  }, []);

  const loadItems = useCallback(
    async (targetPage = page) => {
      setLoading(true);
      setErrorMessage(null);
      try {
        const qs = buildQuery({
          q: debouncedQuery,
          category_id: categoryId,
          stock_status: stockStatus,
          expiry_status: expiryStatus,
          sort,
          page: targetPage,
        });
        const res = await apiRequest<ItemsListPayload>(`items?${qs}`);
        setItems(res.data.items || []);
        setPagination(res.data.pagination);
        setPage(res.data.pagination?.page || targetPage);
      } catch (error) {
        setErrorMessage(error instanceof Error ? error.message : 'Gagal memuat data barang.');
      } finally {
        setLoading(false);
      }
    },
    [categoryId, debouncedQuery, expiryStatus, page, sort, stockStatus],
  );

  useEffect(() => {
    loadItems(page);
  }, [debouncedQuery, categoryId, stockStatus, expiryStatus, sort, page, loadItems]);

  const loadItemHistoryPage = async (item: ItemRecord, txPage = 1) => {
    setHistoryLoading(true);
    try {
      const qs = buildQuery({ tx_page: txPage, tx_per_page: 20 });
      const res = await apiRequest<ItemHistoryPayload>(`items/${item.id}/history?${qs}`);
      setHistoryItem(res.data.item || item);
      setHistoryTx(res.data.transactions || []);
      setHistoryTxPagination(res.data.transactions_pagination || null);
      if (txPage === 1) {
        setHistoryAudits(res.data.audit_logs || []);
      }
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Gagal memuat kartu stok.', 'error');
    } finally {
      setHistoryLoading(false);
    }
  };

  const openHistoryModal = async (item: ItemRecord) => {
    setHistoryItem(item);
    setHistoryTab('stock');
    setHistoryTx([]);
    setHistoryTxPagination(null);
    setHistoryAudits([]);
    setHistoryOpen(true);
    await loadItemHistoryPage(item, 1);
  };

  const ensureFormOptions = async () => {
    const [catRes, supRes] = await Promise.all([
      apiRequest<OptionItem[]>('categories/options'),
      apiRequest<OptionItem[]>('suppliers/options'),
    ]);
    setCategories(catRes.data || []);
    setSuppliers(supRes.data || []);
  };

  const openAddModal = async () => {
    setFormError(null);
    setEditingItem(null);
    setForm(EMPTY_FORM);
    try {
      await ensureFormOptions();
      setEditorOpen(true);
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Gagal memuat pilihan form.', 'error');
    }
  };

  const openEditModal = async (id: number) => {
    setFormError(null);
    try {
      const [itemRes] = await Promise.all([
        apiRequest<{ item: ItemRecord }>(`items/${id}`),
        ensureFormOptions(),
      ]);
      const record = itemRes.data.item;
      setEditingItem(record);
      setForm({
        code: record.code ?? '',
        name: record.name ?? '',
        category_id: String(record.category_id ?? ''),
        supplier_id: String(record.supplier_id ?? ''),
        unit: record.unit ?? '',
        stock: String(record.stock ?? 0),
        min_stock: String(record.min_stock ?? 0),
        purchase_price: String(record.purchase_price ?? 0),
        selling_price: String(record.selling_price ?? 0),
        expired_at: record.expired_at ?? '',
      });
      setEditorOpen(true);
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Gagal memuat detail barang.', 'error');
    }
  };

  const handleSave = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setFormError(null);
    setSaving(true);

    const payload: Record<string, unknown> = {
      code: form.code,
      name: form.name,
      category_id: Number(form.category_id),
      supplier_id: Number(form.supplier_id),
      unit: form.unit,
      min_stock: Number(form.min_stock),
      purchase_price: form.purchase_price,
      selling_price: form.selling_price,
      expired_at: form.expired_at || '',
    };
    if (!editingItem) {
      payload.stock = Number(form.stock);
    }

    try {
      const endpoint = editingItem ? `items/${editingItem.id}/update` : 'items';
      const res = await apiRequest<{ item: ItemRecord }>(endpoint, {
        method: 'POST',
        body: payload,
      });
      setEditorOpen(false);
      await loadItems(page);
      showToast(res.message || 'Data barang berhasil disimpan.', 'success');
    } catch (error) {
      setFormError(
        error instanceof ApiError ? error.message : 'Gagal menyimpan data barang.',
      );
    } finally {
      setSaving(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiRequest(`items/${deleteTarget.id}/delete`, { method: 'POST' });
      setDeleteTarget(null);
      await loadItems(page);
      showToast(res.message || 'Barang berhasil dihapus.', 'success');
    } catch (error) {
      setDeleteTarget(null);
      showToast(error instanceof Error ? error.message : 'Gagal menghapus barang.', 'error');
    } finally {
      setDeleting(false);
    }
  };

  const hasFilters = Boolean(
    queryInput.trim() || categoryId || stockStatus || expiryStatus || sort !== 'name_asc',
  );
  const resetFilters = () => {
    setQueryInput('');
    setDebouncedQuery('');
    setCategoryId('');
    setStockStatus('');
    setExpiryStatus('');
    setSort('name_asc');
    setPage(1);
  };

  const exportPath = useMemo(() => {
    const qs = buildQuery({
      q: debouncedQuery,
      category_id: categoryId,
      stock_status: stockStatus,
      expiry_status: expiryStatus,
      sort,
    });
    return `items/export${qs ? `?${qs}` : ''}`;
  }, [categoryId, debouncedQuery, expiryStatus, sort, stockStatus]);

  const [exporting, setExporting] = useState(false);

  const handleExport = async () => {
    if (exporting) return;
    setExporting(true);
    try {
      await downloadCsv(exportPath, 'laporan-stok-barang.csv');
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Gagal mengekspor CSV.', 'error');
    } finally {
      setExporting(false);
    }
  };

  const marginPreview = useMemo(() => {
    const buy = Number(form.purchase_price || 0);
    const sell = Number(form.selling_price || 0);
    if (!Number.isFinite(buy) || !Number.isFinite(sell)) return null;
    return sell - buy;
  }, [form.purchase_price, form.selling_price]);

  const colCount = isAdmin ? 12 : 11;

  return (
    <div className="crud-page">
      <div className="wms-page-head">
        <div>
          <h2 className="page-heading">Data Barang</h2>
          <p className="page-sub">
            <span className="num">{pagination ? formatNumber(pagination.total) : '–'}</span> barang terdaftar
          </p>
        </div>
        {isAdmin ? (
          <div className="d-flex flex-wrap gap-2">
            <button
              type="button"
              className="btn-soft"
              disabled={exporting}
              onClick={handleExport}
            >
              <Download size={15} strokeWidth={1.75} /> {exporting ? 'Mengekspor…' : 'Ekspor CSV'}
            </button>
            <button
              type="button"
              className="btn btn-primary-ui cta-btn"
              onClick={openAddModal}
            >
              <Plus size={16} strokeWidth={1.75} /> Tambah Barang
            </button>
          </div>
        ) : null}
      </div>

      {errorMessage ? (
        <div className="alert alert-danger mb-0" role="alert">
          {errorMessage}
        </div>
      ) : null}

      <div className="wms-table-card">
        <div className="wms-filter-bar">
          <div className="wms-toolbar">
            <div className="field-wrap">
              <Tags size={16} className="field-icon" />
              <select
                className="form-select filter-control"
                aria-label="Filter kategori"
                value={categoryId}
                onChange={(e) => {
                  setCategoryId(e.target.value);
                  setPage(1);
                }}
              >
                <option value="">Semua kategori</option>
                {categories.map((cat) => (
                  <option key={cat.id} value={String(cat.id)}>
                    {cat.name}
                  </option>
                ))}
              </select>
            </div>

            <div className="field-wrap wms-search-wrap">
              <Search size={16} className="field-icon" />
              <input
                className="form-control search-control"
                type="search"
                placeholder="Cari kode / nama barang"
                value={queryInput}
                onChange={(e) => setQueryInput(e.target.value)}
              />
              {queryInput ? (
                <button
                  type="button"
                  className="wms-clear-btn"
                  aria-label="Bersihkan pencarian"
                  onClick={() => {
                    setQueryInput('');
                    setDebouncedQuery('');
                    setPage(1);
                  }}
                >
                  <X size={13} strokeWidth={2} />
                </button>
              ) : null}
            </div>

            <select
              className="form-select w-auto"
              aria-label="Filter status stok"
              value={stockStatus}
              onChange={(e) => {
                setStockStatus(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Semua status stok</option>
              <option value="ok">Stok aman</option>
              <option value="low">Stok menipis</option>
              <option value="out">Stok habis</option>
            </select>

            <select
              className="form-select w-auto"
              aria-label="Filter status kadaluarsa"
              value={expiryStatus}
              onChange={(e) => {
                setExpiryStatus(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Semua kadaluarsa</option>
              <option value="attention">Perlu perhatian (≤ 30 hari)</option>
              <option value="expired">Sudah kadaluarsa</option>
              <option value="expiring_soon">Segera (1–30 hari)</option>
              <option value="safe">Aman (&gt; 30 hari)</option>
              <option value="none">Tanpa tanggal</option>
            </select>

            <select
              className="form-select w-auto"
              aria-label="Urutkan barang"
              value={sort}
              onChange={(e) => {
                setSort(e.target.value);
                setPage(1);
              }}
            >
              <option value="name_asc">Nama A → Z</option>
              <option value="name_desc">Nama Z → A</option>
              <option value="stock_asc">Stok paling sedikit</option>
              <option value="stock_desc">Stok terbanyak</option>
              <option value="selling_desc">Harga jual tertinggi</option>
              <option value="selling_asc">Harga jual terendah</option>
              <option value="newest">Terbaru</option>
            </select>

            {hasFilters ? (
              <button type="button" className="wms-reset-btn" onClick={resetFilters}>
                <RotateCcw size={13} /> Reset filter
              </button>
            ) : null}
          </div>
        </div>

        <div className="table-responsive">
          <table className="table table-ui align-middle mb-0">
            <thead>
              <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Supplier</th>
                <th>Satuan</th>
                <th>Stok</th>
                <th>Stok Min</th>
                <th>Kadaluarsa</th>
                {isAdmin ? <th className="text-end">Harga Beli</th> : null}
                <th className="text-end">Harga Jual</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody data-table-body>
              {loading ? (
                <SkeletonRows columns={colCount} rows={5} />
              ) : items.length === 0 ? (
                <EmptyTableRow
                  colSpan={colCount}
                  icon={<Package size={20} strokeWidth={1.6} />}
                  title={hasFilters ? 'Barang tidak ditemukan' : 'Belum ada data barang'}
                  description={
                    hasFilters
                      ? 'Tidak ada barang yang cocok dengan kata kunci atau kategori yang dipilih.'
                      : 'Tambahkan barang baru untuk mulai mencatat persediaan gudang.'
                  }
                  action={
                    hasFilters ? (
                      <button type="button" className="wms-reset-btn" onClick={resetFilters}>
                        <RotateCcw size={13} /> Reset filter
                      </button>
                    ) : isAdmin ? (
                      <button type="button" className="btn-soft" onClick={openAddModal}>
                        <Plus size={14} /> Tambah Barang Pertama
                      </button>
                    ) : null
                  }
                />
              ) : (
                items.map((item, idx) => {
                  const rowNo =
                    ((pagination?.page || 1) - 1) * (pagination?.per_page || 10) + idx + 1;
                  const stockNum = Number(item.stock);
                  const minNum = Number(item.min_stock);
                  const isEmpty = stockNum <= 0;
                  const low = stockNum <= minNum;

                  return (
                    <tr key={item.id}>
                      <td>{rowNo}</td>
                      <td className="text-nowrap">
                        <span className="wms-code-chip num">{item.code}</span>
                      </td>
                      <td className="fw-medium">{item.name}</td>
                      <td className="text-nowrap">
                        <span className="wms-cat-chip">{item.category_name}</span>
                      </td>
                      <td>{item.supplier_name}</td>
                      <td className="text-nowrap">{item.unit}</td>
                      <td className="num text-nowrap">
                        <span className={`pill ${low ? 'pill-low' : 'pill-ok'}`}>
                          <span className="num">{item.stock}</span>
                          {isEmpty ? ' Habis' : low ? ' Menipis' : ''}
                        </span>
                      </td>
                      <td className="num text-nowrap">{item.min_stock}</td>
                      <td className="text-nowrap">
                        {item.expired_at ? (
                          <div className="expiry-cell">
                            <span className="num">{formatDateId(item.expired_at)}</span>
                            <span className={`pill ${expiryPillClass(item.expiry_status)}`}>
                              {expiryStatusLabel(item.expiry_status, item.days_until_expiry)}
                            </span>
                          </div>
                        ) : (
                          <span className="text-muted">-</span>
                        )}
                      </td>
                      {isAdmin ? (
                        <td className="num text-end text-nowrap">{formatMoney(item.purchase_price)}</td>
                      ) : null}
                      <td className="num text-end text-nowrap">{formatMoney(item.selling_price)}</td>
                      <td className="text-nowrap">
                        <button
                          type="button"
                          className="icon-btn"
                          aria-label="Kartu stok & audit"
                          data-tip="Kartu Stok"
                          onClick={() => openHistoryModal(item)}
                        >
                          <History size={15} strokeWidth={1.5} />
                        </button>
                        <button
                          type="button"
                          className="icon-btn"
                          aria-label="Catat mutasi stok"
                          data-tip="Catat Stok"
                          onClick={() =>
                            onStartTransaction({
                              itemId: Number(item.id),
                              type: low ? 'in' : 'out',
                            })
                          }
                        >
                          <ArrowLeftRight size={15} strokeWidth={1.5} />
                        </button>
                        {isAdmin ? (
                          <>
                            <button
                              type="button"
                              className="icon-btn"
                              aria-label="Edit"
                              data-tip="Edit"
                              onClick={() => openEditModal(item.id)}
                            >
                              <SquarePen size={16} strokeWidth={1.5} />
                            </button>
                            <button
                              type="button"
                              className="icon-btn icon-btn-danger"
                              aria-label="Hapus"
                              data-tip="Hapus"
                              onClick={() => setDeleteTarget(item)}
                            >
                              <Trash2 size={16} strokeWidth={1.5} />
                            </button>
                          </>
                        ) : null}
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </div>

      <Pagination pagination={pagination} onPageChange={(next) => setPage(next)} />

      <Modal
        open={editorOpen}
        title={editingItem ? 'Ubah Barang' : 'Tambah Barang'}
        dialogClassName="modal-lg modal-dialog-scrollable"
        onClose={() => !saving && setEditorOpen(false)}
        footer={
          <>
            <button
              type="button"
              className="btn btn-outline-secondary"
              disabled={saving}
              onClick={() => setEditorOpen(false)}
            >
              Batal
            </button>
            <button type="submit" form="item-editor-form" className="btn btn-primary-ui" disabled={saving}>
              {saving ? 'Menyimpan…' : 'Simpan'}
            </button>
          </>
        }
      >
        <form id="item-editor-form" onSubmit={handleSave}>
          {formError ? (
            <div className="alert alert-danger" role="alert" aria-live="polite">
              {formError}
            </div>
          ) : null}

          <div className="wms-form-grid">
            <div>
              <label className="form-label" htmlFor="item-code">
                Kode barang
              </label>
              <input
                id="item-code"
                className="form-control"
                type="text"
                maxLength={30}
                placeholder="Mis. BRG-001"
                required
                value={form.code}
                onChange={(e) => setForm((f) => ({ ...f, code: e.target.value.toUpperCase() }))}
              />
            </div>

            <div>
              <label className="form-label" htmlFor="item-unit">
                Satuan
              </label>
              <input
                id="item-unit"
                className="form-control"
                type="text"
                maxLength={20}
                placeholder="Mis. Pcs, Box, Kg"
                required
                value={form.unit}
                onChange={(e) => setForm((f) => ({ ...f, unit: e.target.value }))}
              />
            </div>

            <div className="wms-form-span-2">
              <label className="form-label" htmlFor="item-name">
                Nama barang
              </label>
              <input
                id="item-name"
                className="form-control"
                type="text"
                maxLength={150}
                placeholder="Masukkan nama lengkap barang"
                required
                value={form.name}
                onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
              />
            </div>

            <div>
              <label className="form-label" htmlFor="item-category">
                Kategori
              </label>
              <select
                id="item-category"
                className="form-select"
                required
                value={form.category_id}
                onChange={(e) => setForm((f) => ({ ...f, category_id: e.target.value }))}
              >
                <option value="">Pilih kategori</option>
                {categories.map((c) => (
                  <option key={c.id} value={String(c.id)}>
                    {c.name}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label className="form-label" htmlFor="item-supplier">
                Supplier
              </label>
              <select
                id="item-supplier"
                className="form-select"
                required
                value={form.supplier_id}
                onChange={(e) => setForm((f) => ({ ...f, supplier_id: e.target.value }))}
              >
                <option value="">Pilih supplier</option>
                {suppliers.map((s) => (
                  <option key={s.id} value={String(s.id)}>
                    {s.name}
                  </option>
                ))}
              </select>
            </div>

            {!editingItem ? (
              <div>
                <label className="form-label" htmlFor="item-stock">
                  Stok awal
                </label>
                <input
                  id="item-stock"
                  className="form-control"
                  type="number"
                  min={0}
                  step={1}
                  required
                  value={form.stock}
                  onChange={(e) => setForm((f) => ({ ...f, stock: e.target.value }))}
                />
              </div>
            ) : null}

            <div className={editingItem ? 'wms-form-span-2' : ''}>
              <label className="form-label" htmlFor="item-min-stock">
                Stok minimum (batas peringatan)
              </label>
              <input
                id="item-min-stock"
                className="form-control"
                type="number"
                min={0}
                step={1}
                required
                value={form.min_stock}
                onChange={(e) => setForm((f) => ({ ...f, min_stock: e.target.value }))}
              />
            </div>

            <div>
              <label className="form-label" htmlFor="item-purchase-price">
                Harga beli (Rp)
              </label>
              <input
                id="item-purchase-price"
                className="form-control"
                type="number"
                min={0}
                step="0.01"
                required
                value={form.purchase_price}
                onChange={(e) => setForm((f) => ({ ...f, purchase_price: e.target.value }))}
              />
            </div>

            <div>
              <label className="form-label" htmlFor="item-selling-price">
                Harga jual (Rp)
              </label>
              <input
                id="item-selling-price"
                className="form-control"
                type="number"
                min={0}
                step="0.01"
                required
                value={form.selling_price}
                onChange={(e) => setForm((f) => ({ ...f, selling_price: e.target.value }))}
              />
            </div>

            <div className="wms-form-span-2">
              <label className="form-label" htmlFor="item-expired-at">
                Tanggal kadaluarsa (opsional)
              </label>
              <div className="expiry-date-row">
                <input
                  id="item-expired-at"
                  className="form-control"
                  type="date"
                  value={form.expired_at}
                  onChange={(e) => setForm((f) => ({ ...f, expired_at: e.target.value }))}
                />
                {form.expired_at ? (
                  <button
                    type="button"
                    className="btn btn-outline-secondary text-nowrap"
                    onClick={() => setForm((f) => ({ ...f, expired_at: '' }))}
                  >
                    Kosongkan
                  </button>
                ) : null}
              </div>
              <div className="form-text">
                Kosongkan untuk barang yang tidak memiliki tanggal kadaluarsa.
              </div>
            </div>

            {marginPreview !== null ? (
              <div className="wms-form-span-2 wms-margin-hint">
                <span>Estimasi selisih harga (jual − beli)</span>
                <strong className={`num ${marginPreview < 0 ? 'text-danger' : 'text-dark'}`}>
                  {formatMoney(marginPreview)}
                  {form.unit ? ` / ${form.unit}` : ''}
                </strong>
              </div>
            ) : null}
          </div>
        </form>
      </Modal>

      <ConfirmDeleteModal
        open={deleteTarget !== null}
        message={`Hapus barang${deleteTarget ? ` “${deleteTarget.name}”` : ''}? Tindakan ini tidak dapat dibatalkan.`}
        submitting={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />

      <Modal
        open={historyOpen}
        title={historyItem ? `Kartu Stok: ${historyItem.name}` : 'Kartu Stok Barang'}
        dialogClassName="modal-lg modal-dialog-scrollable"
        onClose={() => setHistoryOpen(false)}
        footer={
          <button type="button" className="btn btn-light" onClick={() => setHistoryOpen(false)}>
            Tutup
          </button>
        }
      >
        {historyItem ? (
          <div className="d-flex flex-column gap-3">
            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded-3 bg-light border">
              <div>
                <span className="wms-code-chip num me-2">{historyItem.code}</span>
                <strong>{historyItem.name}</strong>
                <div className="text-muted small mt-1">
                  {historyItem.category_name} · {historyItem.supplier_name}
                </div>
              </div>
              <div className="text-end">
                <div className="small text-muted">Stok saat ini</div>
                <strong className="num fs-5">
                  {formatNumber(historyItem.stock)} {historyItem.unit}
                </strong>
              </div>
            </div>

            <div className="wms-tabs" role="tablist">
              <button
                type="button"
                role="tab"
                aria-selected={historyTab === 'stock'}
                className={`wms-tab-btn ${historyTab === 'stock' ? 'is-active' : ''}`}
                onClick={() => setHistoryTab('stock')}
              >
                Mutasi Stok ({historyTxPagination?.total ?? historyTx.length})
              </button>
              <button
                type="button"
                role="tab"
                aria-selected={historyTab === 'audit'}
                className={`wms-tab-btn ${historyTab === 'audit' ? 'is-active' : ''}`}
                onClick={() => setHistoryTab('audit')}
              >
                Audit Perubahan ({historyAudits.length})
              </button>
            </div>

            {historyLoading ? (
              <div className="text-muted small py-4 text-center">Memuat riwayat barang…</div>
            ) : historyTab === 'stock' ? (
              historyTx.length === 0 ? (
                <div className="text-muted small py-4 text-center">
                  Belum ada mutasi stok tercatat untuk barang ini.
                </div>
              ) : (
                <>
                  <div className="table-responsive">
                  <table className="table table-ui align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Stok (Sebelum → Sesudah)</th>
                        <th>Petugas</th>
                        <th>Catatan</th>
                      </tr>
                    </thead>
                    <tbody>
                      {historyTx.map((tx) => {
                        const isOpname = tx.movement_kind === 'opname';
                        const isIn = tx.type === 'in';
                        return (
                          <tr key={tx.id}>
                            <td className="num">{formatDateId(tx.transaction_date)}</td>
                            <td>
                              <span
                                className={`pill ${
                                  isOpname ? 'pill-opname' : isIn ? 'pill-in' : 'pill-out'
                                }`}
                              >
                                {tx.type_label}
                              </span>
                            </td>
                            <td className="num">
                              {isIn ? '+' : '−'}
                              {formatNumber(tx.quantity)} {tx.unit}
                            </td>
                            <td className="num">
                              {tx.stock_before !== null &&
                              tx.stock_before !== undefined &&
                              tx.stock_after !== null &&
                              tx.stock_after !== undefined
                                ? `${formatNumber(tx.stock_before)} → ${formatNumber(tx.stock_after)}`
                                : '–'}
                            </td>
                            <td>{tx.user_name}</td>
                            <td className="text-muted">{tx.notes || '–'}</td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
                {historyTxPagination && historyTxPagination.page_count > 1 ? (
                  <div className="mt-3">
                    <Pagination
                      pagination={historyTxPagination}
                      onPageChange={(next) => {
                        if (historyItem) {
                          void loadItemHistoryPage(historyItem, next);
                        }
                      }}
                    />
                  </div>
                ) : null}
                </>
              )
            ) : historyAudits.length === 0 ? (
              <div className="text-muted small py-4 text-center">
                {isAdmin
                  ? 'Belum ada riwayat perubahan data master / harga untuk barang ini.'
                  : 'Belum ada riwayat perubahan data master untuk barang ini.'}
              </div>
            ) : (
              <div className="wms-audit-list">
                {historyAudits.map((log) => (
                  <div key={log.id} className="wms-audit-item">
                    <div className="wms-audit-head">
                      <span>
                        <strong className="me-2">
                          {log.action === 'create' ? 'Barang Dibuat' : 'Data Diubah'}
                        </strong>
                        oleh {log.user_name}
                      </span>
                      <span className="text-muted num">{log.created_at}</span>
                    </div>
                    <div className="wms-audit-diff">
                      {Object.entries(log.changes || {})
                        .filter(([field]) => isAdmin || field !== 'purchase_price')
                        .map(([field, diff]) => (
                        <span key={field}>
                          <strong>{AUDIT_FIELD_LABELS[field] || field}:</strong>{' '}
                          <span className="text-muted">{String(diff.old ?? '–')}</span> →{' '}
                          <span>{String(diff.new ?? '–')}</span>
                        </span>
                      ))}
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        ) : null}
      </Modal>
    </div>
  );
}
