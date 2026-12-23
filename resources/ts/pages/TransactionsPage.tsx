import { useCallback, useEffect, useMemo, useState, type FormEvent } from 'react';
import {
  ArrowDown,
  ArrowDownLeft,
  ArrowLeftRight,
  ArrowUpRight,
  ClipboardCheck,
  Download,
  RotateCcw,
  Search,
  X,
} from 'lucide-react';
import { ItemCombobox } from '../components/ItemCombobox';
import { Pagination } from '../components/Pagination';
import { EmptyTableRow, SkeletonRows } from '../components/TableState';
import {
  ApiError,
  apiRequest,
  buildQuery,
  downloadCsv,
  formatNumber,
  showToast,
  todayIso,
} from '../lib/api';
import type {
  Pagination as PaginationData,
  TransactionDraft,
  TransactionItemOption,
  TransactionRecord,
} from '../types';

interface TransactionsListPayload {
  transactions: TransactionRecord[];
  pagination: PaginationData;
}

interface TransactionsPageProps {
  isAdmin: boolean;
  draft?: TransactionDraft | null;
  onConsumeDraft?: () => void;
}

type TxTypeFilter = '' | 'in' | 'out';
type TxKindFilter = '' | 'regular' | 'opname';
type TxFormMode = 'regular' | 'opname';

const OPNAME_REASONS = [
  'Hasil stock opname berkala',
  'Barang rusak / kadaluarsa',
  'Barang hilang / selisih hitung',
  'Koreksi pencatatan sebelumnya',
  'Retur pelanggan / bonus supplier',
];

export function TransactionsPage({ isAdmin, draft, onConsumeDraft }: TransactionsPageProps) {
  const [transactions, setTransactions] = useState<TransactionRecord[]>([]);
  const [pagination, setPagination] = useState<PaginationData | null>(null);
  const [itemOptions, setItemOptions] = useState<TransactionItemOption[]>([]);
  const [page, setPage] = useState(1);
  const [typeFilter, setTypeFilter] = useState<TxTypeFilter>('');
  const [kindFilter, setKindFilter] = useState<TxKindFilter>('');
  const [itemFilter, setItemFilter] = useState('');
  const [searchInput, setSearchInput] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const [loading, setLoading] = useState(true);
  const [listError, setListError] = useState<string | null>(null);

  const [formMode, setFormMode] = useState<TxFormMode>('regular');
  const [txType, setTxType] = useState<'in' | 'out'>('in');
  const [itemId, setItemId] = useState('');
  const [quantity, setQuantity] = useState('1');
  const [actualStock, setActualStock] = useState('0');
  const [opnameReason, setOpnameReason] = useState(OPNAME_REASONS[0]);
  const [txDate, setTxDate] = useState(todayIso);
  const [notes, setNotes] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setDebouncedSearch(searchInput.trim());
      setPage(1);
    }, 250);
    return () => window.clearTimeout(timer);
  }, [searchInput]);

  const loadItemOptions = useCallback(async () => {
    const res = await apiRequest<TransactionItemOption[]>('transactions/items');
    setItemOptions(res.data || []);
  }, []);

  const loadTransactions = useCallback(
    async (targetPage = page) => {
      if (dateFrom && dateTo && dateFrom > dateTo) {
        setListError('Rentang tanggal tidak valid: tanggal mulai tidak boleh melebihi tanggal akhir.');
        setTransactions([]);
        setPagination(null);
        setLoading(false);
        return;
      }
      setLoading(true);
      setListError(null);
      try {
        const qs = buildQuery({
          type: typeFilter,
          movement_kind: kindFilter,
          item_id: itemFilter,
          q: debouncedSearch,
          date_from: dateFrom,
          date_to: dateTo,
          page: targetPage,
        });
        const res = await apiRequest<TransactionsListPayload>(`transactions?${qs}`);
        setTransactions(res.data.transactions || []);
        setPagination(res.data.pagination);
        setPage(res.data.pagination?.page || targetPage);
      } catch (error) {
        setListError(error instanceof Error ? error.message : 'Gagal memuat riwayat transaksi.');
      } finally {
        setLoading(false);
      }
    },
    [dateFrom, dateTo, debouncedSearch, itemFilter, kindFilter, page, typeFilter],
  );

  useEffect(() => {
    loadItemOptions().catch((error) =>
      showToast(error instanceof Error ? error.message : 'Gagal memuat daftar barang.', 'error'),
    );
  }, [loadItemOptions]);

  useEffect(() => {
    if (!draft || itemOptions.length === 0) return;
    const matched = itemOptions.find(
      (opt) =>
        (draft.itemId && Number(opt.id) === Number(draft.itemId)) ||
        (draft.itemCode && opt.code === draft.itemCode),
    );
    if (draft.mode) {
      setFormMode(isAdmin ? draft.mode : 'regular');
    }
    if (draft.type) {
      setTxType(draft.type);
    }
    if (matched) {
      setItemId(String(matched.id));
      setActualStock(String(matched.stock ?? 0));
    }
    onConsumeDraft?.();
  }, [draft, isAdmin, itemOptions, onConsumeDraft]);

  useEffect(() => {
    loadTransactions(page);
  }, [typeFilter, kindFilter, itemFilter, debouncedSearch, dateFrom, dateTo, page, loadTransactions]);

  const selectedItem = useMemo(
    () => itemOptions.find((opt) => String(opt.id) === String(itemId)) ?? null,
    [itemId, itemOptions],
  );

  const qtyNum = Math.max(0, Number(quantity || 0));
  const projectedStock = useMemo(() => {
    if (!selectedItem) return null;
    const current = Number(selectedItem.stock || 0);
    return txType === 'in' ? current + qtyNum : current - qtyNum;
  }, [qtyNum, selectedItem, txType]);

  const actualStockNum = Number(actualStock);
  const opnameDelta = useMemo(() => {
    if (!selectedItem || Number.isNaN(actualStockNum)) return null;
    return actualStockNum - Number(selectedItem.stock || 0);
  }, [actualStockNum, selectedItem]);

  const stockInsufficient =
    formMode === 'regular' &&
    selectedItem !== null &&
    txType === 'out' &&
    qtyNum > Number(selectedItem.stock || 0);

  const opnameNoChange =
    formMode === 'opname' && selectedItem !== null && opnameDelta !== null && opnameDelta === 0;

  const handleSelectItemForForm = (nextId: string) => {
    setItemId(nextId);
    const matched = itemOptions.find((opt) => String(opt.id) === String(nextId));
    if (matched) {
      setActualStock(String(matched.stock ?? 0));
    }
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!itemId) {
      setFormError('Pilih barang terlebih dahulu.');
      return;
    }

    if (isAdmin && formMode === 'opname') {
      if (opnameNoChange) {
        setFormError('Stok fisik sama dengan stok sistem saat ini. Tidak ada selisih yang perlu disesuaikan.');
        return;
      }
      setFormError(null);
      setSubmitting(true);
      try {
        const res = await apiRequest('transactions/opname', {
          method: 'POST',
          body: {
            item_id: Number(itemId),
            actual_stock: Number(actualStock),
            reason: opnameReason,
            transaction_date: txDate,
            notes,
          },
        });
        setItemId('');
        setActualStock('0');
        setTxDate(todayIso());
        setNotes('');
        await Promise.all([loadItemOptions(), loadTransactions(1)]);
        showToast(res.message || 'Penyesuaian stock opname berhasil disimpan.', 'success');
      } catch (error) {
        setFormError(error instanceof ApiError ? error.message : 'Gagal menyimpan stock opname.');
      } finally {
        setSubmitting(false);
      }
      return;
    }

    if (stockInsufficient && selectedItem) {
      setFormError(
        `Jumlah keluar melebihi stok tersedia (${selectedItem.stock} ${selectedItem.unit}).`,
      );
      return;
    }
    setFormError(null);
    setSubmitting(true);

    try {
      const res = await apiRequest('transactions', {
        method: 'POST',
        body: {
          type: txType,
          item_id: Number(itemId),
          quantity: Number(quantity),
          transaction_date: txDate,
          notes,
        },
      });
      setTxType('in');
      setItemId('');
      setQuantity('1');
      setTxDate(todayIso());
      setNotes('');
      await Promise.all([loadItemOptions(), loadTransactions(1)]);
      showToast(res.message || 'Transaksi berhasil disimpan.', 'success');
    } catch (error) {
      setFormError(error instanceof ApiError ? error.message : 'Gagal menyimpan transaksi.');
    } finally {
      setSubmitting(false);
    }
  };

  const hasFilters = Boolean(
    typeFilter || kindFilter || itemFilter || searchInput.trim() || dateFrom || dateTo,
  );
  const resetFilters = () => {
    setTypeFilter('');
    setKindFilter('');
    setItemFilter('');
    setSearchInput('');
    setDebouncedSearch('');
    setDateFrom('');
    setDateTo('');
    setPage(1);
  };

  const exportPath = useMemo(() => {
    const qs = buildQuery({
      type: typeFilter,
      movement_kind: kindFilter,
      item_id: itemFilter,
      q: debouncedSearch,
      date_from: dateFrom,
      date_to: dateTo,
    });
    return `transactions/export${qs ? `?${qs}` : ''}`;
  }, [dateFrom, dateTo, debouncedSearch, itemFilter, kindFilter, typeFilter]);

  const [exporting, setExporting] = useState(false);

  const handleExportCsv = async () => {
    if (exporting) return;
    setExporting(true);
    try {
      await downloadCsv(exportPath, 'laporan-transaksi-stok.csv');
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Gagal mengekspor CSV.', 'error');
    } finally {
      setExporting(false);
    }
  };

  const todayStr = todayIso();
  const last7DaysStr = useMemo(() => {
    const d = new Date();
    d.setDate(d.getDate() - 6);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }, []);

  const isTodayPreset = dateFrom === todayStr && dateTo === todayStr;
  const is7DaysPreset = dateFrom === last7DaysStr && dateTo === todayStr;

  const segIndex = typeFilter === '' ? 0 : typeFilter === 'in' ? 1 : 2;
  const effectiveMode: TxFormMode = isAdmin ? formMode : 'regular';

  return (
    <div className="crud-page">
      <div className="wms-page-head">
        <div>
          <h2 className="page-heading">Transaksi Stok</h2>
          <p className="page-sub">
            <span className="num">{pagination ? formatNumber(pagination.total) : '–'}</span>{' '}
            {isAdmin
              ? 'riwayat mutasi & stock opname tercatat'
              : 'riwayat mutasi stok tercatat'}
          </p>
        </div>
        {isAdmin ? (
          <button
            type="button"
            className="btn-soft"
            disabled={exporting}
            onClick={handleExportCsv}
          >
            <Download size={15} strokeWidth={1.75} /> {exporting ? 'Mengekspor…' : 'Ekspor CSV'}
          </button>
        ) : null}
      </div>

      <div className="wms-tx-grid">
        <div className="wms-tx-form-col">
          <div className="wms-tx-card">
            <div className="wms-tx-card-head">
              <span className="wms-tx-card-icon">
                {effectiveMode === 'opname' ? (
                  <ClipboardCheck size={16} strokeWidth={1.75} />
                ) : (
                  <ArrowLeftRight size={16} strokeWidth={1.75} />
                )}
              </span>
              <h3 className="wms-tx-card-title">
                {effectiveMode === 'opname' ? 'Penyesuaian Stock Opname' : 'Input Transaksi'}
              </h3>
            </div>

            {isAdmin ? (
              <div className="wms-tabs w-100 mb-3" role="tablist" aria-label="Mode pencatatan stok">
                <button
                  type="button"
                  role="tab"
                  aria-selected={effectiveMode === 'regular'}
                  className={`wms-tab-btn flex-fill justify-content-center ${
                    effectiveMode === 'regular' ? 'is-active' : ''
                  }`}
                  onClick={() => {
                    setFormMode('regular');
                    setFormError(null);
                  }}
                >
                  <ArrowLeftRight size={14} /> Mutasi Biasa
                </button>
                <button
                  type="button"
                  role="tab"
                  aria-selected={effectiveMode === 'opname'}
                  className={`wms-tab-btn flex-fill justify-content-center ${
                    effectiveMode === 'opname' ? 'is-active' : ''
                  }`}
                  onClick={() => {
                    setFormMode('opname');
                    setFormError(null);
                    if (selectedItem) {
                      setActualStock(String(selectedItem.stock ?? 0));
                    }
                  }}
                >
                  <ClipboardCheck size={14} /> Stock Opname
                </button>
              </div>
            ) : null}

            {formError ? (
              <div className="alert alert-danger" role="alert" aria-live="polite">
                {formError}
              </div>
            ) : null}

            <form onSubmit={handleSubmit}>
              {effectiveMode === 'regular' ? (
                <div className="mb-3">
                  <span className="form-label d-block">Jenis Transaksi</span>
                  <div className="wms-tx-type-grid" role="group" aria-label="Pilih jenis transaksi">
                    <button
                      type="button"
                      className={`wms-tx-type-btn ${txType === 'in' ? 'is-in' : ''}`}
                      aria-pressed={txType === 'in'}
                      onClick={() => setTxType('in')}
                    >
                      <ArrowDownLeft size={15} strokeWidth={2} /> Masuk
                    </button>
                    <button
                      type="button"
                      className={`wms-tx-type-btn ${txType === 'out' ? 'is-out' : ''}`}
                      aria-pressed={txType === 'out'}
                      onClick={() => setTxType('out')}
                    >
                      <ArrowUpRight size={15} strokeWidth={2} /> Keluar
                    </button>
                  </div>
                </div>
              ) : null}

              <div className="mb-3">
                <label className="form-label" htmlFor="transaction-item">
                  Barang
                </label>
                <ItemCombobox
                  id="transaction-item"
                  items={itemOptions}
                  value={itemId}
                  onChange={handleSelectItemForForm}
                  placeholder="Ketik kode atau nama barang…"
                />
              </div>

              {formMode === 'regular' && selectedItem && projectedStock !== null ? (
                <div className={`wms-stock-preview ${stockInsufficient ? 'is-warn' : ''}`}>
                  <div className="wms-stock-preview-row">
                    <span>Stok saat ini</span>
                    <strong className="num">
                      {formatNumber(selectedItem.stock)} {selectedItem.unit}
                    </strong>
                  </div>
                  <div className="wms-stock-preview-row">
                    <span>Perkiraan setelah transaksi</span>
                    <strong className="num">
                      {formatNumber(projectedStock)} {selectedItem.unit}
                    </strong>
                  </div>
                  {stockInsufficient ? (
                    <div className="mt-1 fw-medium">
                      Jumlah keluar melebihi stok yang tersedia.
                    </div>
                  ) : null}
                </div>
              ) : null}

              {formMode === 'regular' ? (
                <div className="mb-3">
                  <label className="form-label" htmlFor="transaction-quantity">
                    Jumlah {selectedItem ? `(${selectedItem.unit})` : ''}
                  </label>
                  <input
                    className="form-control"
                    id="transaction-quantity"
                    type="number"
                    min={1}
                    step={1}
                    required
                    value={quantity}
                    onChange={(e) => setQuantity(e.target.value)}
                  />
                </div>
              ) : (
                <>
                  {selectedItem ? (
                    <div className={`wms-stock-preview ${opnameNoChange ? 'is-warn' : ''}`}>
                      <div className="wms-stock-preview-row">
                        <span>Stok tercatat sistem</span>
                        <strong className="num">
                          {formatNumber(selectedItem.stock)} {selectedItem.unit}
                        </strong>
                      </div>
                      <div className="wms-stock-preview-row">
                        <span>Selisih penyesuaian</span>
                        <strong className="num">
                          {opnameDelta === null
                            ? '–'
                            : opnameDelta > 0
                              ? `+${formatNumber(opnameDelta)} ${selectedItem.unit}`
                              : opnameDelta < 0
                                ? `−${formatNumber(Math.abs(opnameDelta))} ${selectedItem.unit}`
                                : '0 (sama)'}
                        </strong>
                      </div>
                    </div>
                  ) : null}

                  <div className="mb-3">
                    <label className="form-label" htmlFor="opname-actual-stock">
                      Stok Fisik Aktual {selectedItem ? `(${selectedItem.unit})` : ''}
                    </label>
                    <input
                      className="form-control"
                      id="opname-actual-stock"
                      type="number"
                      min={0}
                      step={1}
                      required
                      value={actualStock}
                      onChange={(e) => setActualStock(e.target.value)}
                    />
                  </div>

                  <div className="mb-3">
                    <label className="form-label" htmlFor="opname-reason">
                      Alasan Penyesuaian
                    </label>
                    <select
                      id="opname-reason"
                      className="form-select"
                      value={opnameReason}
                      onChange={(e) => setOpnameReason(e.target.value)}
                    >
                      {OPNAME_REASONS.map((reason) => (
                        <option key={reason} value={reason}>
                          {reason}
                        </option>
                      ))}
                    </select>
                  </div>
                </>
              )}

              <div className="mb-3">
                <label className="form-label" htmlFor="transaction-date">
                  Tanggal
                </label>
                <input
                  className="form-control"
                  id="transaction-date"
                  type="date"
                  required
                  value={txDate}
                  onChange={(e) => setTxDate(e.target.value)}
                />
              </div>

              <div className="mb-3">
                <label className="form-label" htmlFor="transaction-notes">
                  Catatan (opsional)
                </label>
                <textarea
                  className="form-control"
                  id="transaction-notes"
                  rows={2}
                  maxLength={255}
                  placeholder={
                    formMode === 'opname'
                      ? 'Mis. catatan petugas opname rak A2'
                      : 'Mis. nomor nota supplier atau keterangan'
                  }
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                />
              </div>

              <button
                className="btn btn-primary-ui cta-btn w-100"
                type="submit"
                disabled={submitting || stockInsufficient || opnameNoChange}
              >
                {submitting
                  ? 'Menyimpan…'
                  : formMode === 'opname'
                    ? 'Simpan Penyesuaian Opname'
                    : 'Simpan Transaksi'}
              </button>
            </form>
          </div>
        </div>

        <div className="wms-tx-list-col">
          {listError ? (
            <div className="alert alert-danger" role="alert">
              {listError}
            </div>
          ) : null}

          <div className="wms-table-card">
            <div className="wms-filter-bar">
              <div className="wms-toolbar">
                <div className="seg fx-seg" data-idx={segIndex} role="group" aria-label="Filter jenis transaksi">
                  <span className="seg-thumb" aria-hidden="true" />
                  {([
                    ['', 'Semua'],
                    ['in', 'Masuk'],
                    ['out', 'Keluar'],
                  ] as [TxTypeFilter, string][]).map(([val, label]) => (
                    <button
                      key={val || 'all'}
                      type="button"
                      className={typeFilter === val ? 'is-active' : ''}
                      onClick={() => {
                        setTypeFilter(val);
                        setPage(1);
                      }}
                    >
                      {label}
                    </button>
                  ))}
                </div>

                <div className="wms-date-filter">
                  <label htmlFor="filter_date_from">Dari:</label>
                  <input
                    id="filter_date_from"
                    className="form-control"
                    type="date"
                    aria-label="Tanggal mulai"
                    value={dateFrom}
                    onChange={(e) => {
                      setDateFrom(e.target.value);
                      setPage(1);
                    }}
                  />
                </div>

                <div className="wms-date-filter">
                  <label htmlFor="filter_date_to">Sampai:</label>
                  <input
                    id="filter_date_to"
                    className="form-control"
                    type="date"
                    aria-label="Tanggal akhir"
                    value={dateTo}
                    onChange={(e) => {
                      setDateTo(e.target.value);
                      setPage(1);
                    }}
                  />
                </div>
              </div>

              <div className="wms-toolbar">
                <div className="field-wrap wms-search-wrap">
                  <Search size={16} className="field-icon" />
                  <input
                    className="form-control search-control"
                    type="search"
                    placeholder="Cari barang, catatan, pencatat…"
                    value={searchInput}
                    onChange={(e) => setSearchInput(e.target.value)}
                  />
                  {searchInput ? (
                    <button
                      type="button"
                      className="wms-clear-btn"
                      aria-label="Bersihkan pencarian"
                      onClick={() => {
                        setSearchInput('');
                        setDebouncedSearch('');
                        setPage(1);
                      }}
                    >
                      <X size={13} strokeWidth={2} />
                    </button>
                  ) : null}
                </div>

                <div className="wms-tx-combobox-wrap">
                  <ItemCombobox
                    items={itemOptions}
                    value={itemFilter}
                    onChange={(next) => {
                      setItemFilter(next);
                      setPage(1);
                    }}
                    allowAll
                    allLabel="Semua barang"
                  />
                </div>

                <select
                  className="form-select w-auto"
                  aria-label="Filter kategori mutasi"
                  value={kindFilter}
                  onChange={(e) => {
                    setKindFilter(e.target.value as TxKindFilter);
                    setPage(1);
                  }}
                >
                  <option value="">Semua jenis</option>
                  <option value="regular">Mutasi Biasa</option>
                  <option value="opname">Stock Opname</option>
                </select>
              </div>

              <div className="wms-toolbar">
                <button
                  type="button"
                  className={`wms-chip-btn ${isTodayPreset ? 'is-active' : ''}`}
                  onClick={() => {
                    setDateFrom(todayStr);
                    setDateTo(todayStr);
                    setPage(1);
                  }}
                >
                  Hari ini
                </button>
                <button
                  type="button"
                  className={`wms-chip-btn ${is7DaysPreset ? 'is-active' : ''}`}
                  onClick={() => {
                    setDateFrom(last7DaysStr);
                    setDateTo(todayStr);
                    setPage(1);
                  }}
                >
                  7 Hari
                </button>
                {hasFilters ? (
                  <button type="button" className="wms-reset-btn" onClick={resetFilters}>
                    <RotateCcw size={13} /> Reset
                  </button>
                ) : null}
              </div>
            </div>

            <div className="table-responsive">
              <table className="table table-ui align-middle mb-0">
                <thead>
                  <tr>
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Pencatat</th>
                    <th>Catatan</th>
                  </tr>
                </thead>
                <tbody data-table-body>
                  {loading ? (
                    <SkeletonRows columns={6} rows={5} />
                  ) : transactions.length === 0 ? (
                    <EmptyTableRow
                      colSpan={6}
                      icon={<ArrowLeftRight size={20} strokeWidth={1.6} />}
                      title={hasFilters ? 'Tidak ada transaksi yang cocok' : 'Belum ada riwayat transaksi'}
                      description={
                        hasFilters
                          ? 'Ubah rentang tanggal atau jenis transaksi untuk melihat riwayat lainnya.'
                          : 'Gunakan formulir di samping untuk mencatat barang masuk atau keluar pertama.'
                      }
                      action={
                        hasFilters ? (
                          <button type="button" className="wms-reset-btn" onClick={resetFilters}>
                            <RotateCcw size={13} /> Reset filter
                          </button>
                        ) : null
                      }
                    />
                  ) : (
                    transactions.map((tx) => {
                      const isIn = tx.type === 'in';
                      const isOpname = tx.movement_kind === 'opname';
                      const hasSnapshot =
                        tx.stock_before !== null &&
                        tx.stock_before !== undefined &&
                        tx.stock_after !== null &&
                        tx.stock_after !== undefined;
                      return (
                        <tr key={tx.id}>
                          <td className="num">{tx.transaction_date}</td>
                          <td>
                            <div className="fw-medium">{tx.item_name}</div>
                            <div className="cell-sub num">{tx.item_code}</div>
                          </td>
                          <td>
                            <span
                              className={`pill pill-has-arrow ${
                                isOpname ? 'pill-opname' : isIn ? 'pill-in' : 'pill-out'
                              }`}
                            >
                              {isIn ? (
                                <ArrowDown size={12} strokeWidth={2} className="fx-arrow" aria-hidden="true" />
                              ) : (
                                <ArrowUpRight size={12} strokeWidth={2} className="fx-arrow" aria-hidden="true" />
                              )}
                              {tx.type_label}
                            </span>
                          </td>
                          <td>
                            <div>
                              <span className="num fw-medium">{tx.quantity}</span>{' '}
                              <span className="text-muted">{tx.unit}</span>
                            </div>
                            {hasSnapshot ? (
                              <div className="wms-snap-note num">
                                {formatNumber(tx.stock_before)} → {formatNumber(tx.stock_after)}
                              </div>
                            ) : null}
                          </td>
                          <td>{tx.user_name}</td>
                          <td className="text-muted">{tx.notes || '-'}</td>
                        </tr>
                      );
                    })
                  )}
                </tbody>
              </table>
            </div>
          </div>

          <div className="mt-3">
            <Pagination pagination={pagination} onPageChange={(next) => setPage(next)} />
          </div>
        </div>
      </div>
    </div>
  );
}
