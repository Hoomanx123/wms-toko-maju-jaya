import { useCallback, useEffect, useMemo, useState } from 'react';
import {
  AlertTriangle,
  ArrowLeftRight,
  Download,
  FileBarChart2,
  Package,
  Plus,
  Printer,
  Search,
  Tags,
} from 'lucide-react';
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
  todayIso,
} from '../lib/api';
import { expiryPillClass, expiryStatusLabel } from '../lib/expiry';
import type {
  DashboardSummary,
  ItemRecord,
  LowStockItem,
  OptionItem,
  Pagination as PaginationData,
  TransactionDraft,
  TransactionRecord,
} from '../types';

type ReportTab = 'inventory' | 'low_stock' | 'movements';

interface ReportsPageProps {
  isAdmin: boolean;
  onStartTransaction: (draft: TransactionDraft) => void;
}

interface ItemsListPayload {
  items: ItemRecord[];
  pagination: PaginationData;
}

interface TransactionsListPayload {
  transactions: TransactionRecord[];
  pagination: PaginationData;
}

export function ReportsPage({ isAdmin, onStartTransaction }: ReportsPageProps) {
  const [tab, setTab] = useState<ReportTab>('inventory');
  const [categories, setCategories] = useState<OptionItem[]>([]);
  const [summary, setSummary] = useState<Omit<DashboardSummary, 'low_stock_items'> | null>(null);

  const [invSearch, setInvSearch] = useState('');
  const [invCategory, setInvCategory] = useState('');
  const [invStatus, setInvStatus] = useState('');
  const [invSort, setInvSort] = useState('name_asc');
  const [invPage, setInvPage] = useState(1);
  const [invRows, setInvRows] = useState<ItemRecord[]>([]);
  const [invPagination, setInvPagination] = useState<PaginationData | null>(null);
  const [invLoading, setInvLoading] = useState(true);

  const [lowRows, setLowRows] = useState<LowStockItem[]>([]);
  const [lowLoading, setLowLoading] = useState(false);

  const [movFrom, setMovFrom] = useState('');
  const [movTo, setMovTo] = useState('');
  const [movType, setMovType] = useState('');
  const [movKind, setMovKind] = useState('');
  const [movSearch, setMovSearch] = useState('');
  const [movPage, setMovPage] = useState(1);
  const [movRows, setMovRows] = useState<TransactionRecord[]>([]);
  const [movPagination, setMovPagination] = useState<PaginationData | null>(null);
  const [movLoading, setMovLoading] = useState(false);
  const [printing, setPrinting] = useState(false);
  const [exporting, setExporting] = useState(false);

  useEffect(() => {
    void (async () => {
      try {
        const [catRes, sumRes] = await Promise.all([
          apiRequest<OptionItem[]>('categories/options'),
          apiRequest<Omit<DashboardSummary, 'low_stock_items'>>('items/summary'),
        ]);
        setCategories(catRes.data || []);
        setSummary(sumRes.data);
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal memuat ringkasan laporan.', 'error');
      }
    })();
  }, []);

  const loadInventory = useCallback(async () => {
    setInvLoading(true);
    try {
      const qs = buildQuery({
        q: invSearch.trim(),
        category_id: invCategory,
        stock_status: invStatus,
        sort: invSort,
        page: invPage,
      });
      const res = await apiRequest<ItemsListPayload>(`items${qs ? `?${qs}` : ''}`);
      setInvRows(res.data.items || []);
      setInvPagination(res.data.pagination || null);
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal memuat laporan stok.', 'error');
    } finally {
      setInvLoading(false);
    }
  }, [invSearch, invCategory, invStatus, invSort, invPage]);

  const loadLowStock = useCallback(async () => {
    setLowLoading(true);
    try {
      const res = await apiRequest<LowStockItem[]>('items/low-stock');
      setLowRows(res.data || []);
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal memuat daftar reorder.', 'error');
    } finally {
      setLowLoading(false);
    }
  }, []);

  const loadMovements = useCallback(async () => {
    if (movFrom && movTo && movFrom > movTo) {
      showToast('Tanggal awal tidak boleh melebihi tanggal akhir.', 'error');
      return;
    }
    setMovLoading(true);
    try {
      const qs = buildQuery({
        date_from: movFrom,
        date_to: movTo,
        type: movType,
        movement_kind: movKind,
        q: movSearch.trim(),
        page: movPage,
      });
      const res = await apiRequest<TransactionsListPayload>(`transactions${qs ? `?${qs}` : ''}`);
      setMovRows(res.data.transactions || []);
      setMovPagination(res.data.pagination || null);
    } catch (err) {
      showToast(
        err instanceof ApiError ? err.message : 'Gagal memuat laporan pergerakan.',
        'error',
      );
    } finally {
      setMovLoading(false);
    }
  }, [movFrom, movTo, movType, movKind, movSearch, movPage]);

  useEffect(() => {
    if (tab === 'inventory') {
      void loadInventory();
    } else if (tab === 'low_stock') {
      void loadLowStock();
    } else {
      void loadMovements();
    }
  }, [tab, loadInventory, loadLowStock, loadMovements]);

  const csvPath = useMemo(() => {
    if (tab === 'inventory') {
      const qs = buildQuery({
        q: invSearch.trim(),
        category_id: invCategory,
        stock_status: invStatus,
        sort: invSort,
      });
      return `items/export${qs ? `?${qs}` : ''}`;
    }
    if (tab === 'low_stock') {
      return 'items/export?stock_status=low&sort=stock_asc';
    }
    const qs = buildQuery({
      date_from: movFrom,
      date_to: movTo,
      type: movType,
      movement_kind: movKind,
      q: movSearch.trim(),
    });
    return `transactions/export${qs ? `?${qs}` : ''}`;
  }, [tab, invSearch, invCategory, invStatus, invSort, movFrom, movTo, movType, movKind, movSearch]);

  const handleExportCsv = async () => {
    if (exporting) return;
    setExporting(true);
    try {
      const fallback =
        tab === 'movements' ? 'laporan-transaksi-stok.csv' : 'laporan-stok-barang.csv';
      await downloadCsv(csvPath, fallback);
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal mengekspor CSV.', 'error');
    } finally {
      setExporting(false);
    }
  };

  const tabTitle =
    tab === 'inventory'
      ? isAdmin
        ? 'Laporan Stok & Valuasi Persediaan'
        : 'Laporan Stok Barang'
      : tab === 'low_stock'
        ? 'Laporan Stok Menipis & Reorder'
        : 'Laporan Pergerakan Stok';

  const invTotals = useMemo(() => {
    let totalQty = 0;
    let totalHpp = 0;
    invRows.forEach((item) => {
      const qty = Number(item.stock || 0);
      totalQty += qty;
      if (isAdmin) {
        totalHpp += qty * Number(item.purchase_price || 0);
      }
    });
    return { totalQty, totalHpp };
  }, [invRows, isAdmin]);

  const handlePrint = async () => {
    if (printing) return;
    setPrinting(true);
    try {
      if (tab === 'inventory' && invPagination && invPagination.total > invRows.length) {
        const qs = buildQuery({
          q: invSearch.trim(),
          category_id: invCategory,
          stock_status: invStatus,
          sort: invSort,
          page: 1,
          per_page: 200,
        });
        const res = await apiRequest<ItemsListPayload>(`items?${qs}`);
        setInvRows(res.data.items || []);
        setInvPagination(res.data.pagination || null);
      } else if (tab === 'movements' && movPagination && movPagination.total > movRows.length) {
        const qs = buildQuery({
          date_from: movFrom,
          date_to: movTo,
          type: movType,
          movement_kind: movKind,
          q: movSearch.trim(),
          page: 1,
          per_page: 200,
        });
        const res = await apiRequest<TransactionsListPayload>(`transactions?${qs}`);
        setMovRows(res.data.transactions || []);
        setMovPagination(res.data.pagination || null);
      }
      window.setTimeout(() => {
        window.print();
        setPrinting(false);
      }, 60);
    } catch {
      setPrinting(false);
      window.print();
    }
  };

  return (
    <div className="crud-page">
      <div className="wms-print-only">
        <div className="d-flex justify-content-between align-items-end">
          <div>
            <div className="small text-muted">WMS Toko Maju Jaya</div>
            <h1 className="h4 mb-0">{tabTitle}</h1>
          </div>
          <div className="small text-muted text-end">
            <div>Dicetak: {formatDateId(todayIso())}</div>
            {tab === 'movements' && (movFrom || movTo) ? (
              <div>
                Periode: {movFrom ? formatDateId(movFrom) : 'Awal'} –{' '}
                {movTo ? formatDateId(movTo) : 'Sekarang'}
              </div>
            ) : null}
          </div>
        </div>
      </div>

      <div className="wms-page-head wms-no-print">
        <div>
          <h2 className="page-heading">
            {isAdmin ? 'Laporan & Ekspor Gudang' : 'Laporan Gudang'}
          </h2>
          <p className="page-sub">
            {isAdmin
              ? 'Valuasi stok, daftar reorder supplier, dan riwayat mutasi siap ekspor CSV atau cetak PDF'
              : 'Daftar stok, kebutuhan reorder supplier, dan riwayat mutasi siap cetak PDF'}
          </p>
        </div>
        <div className="d-flex flex-wrap gap-2">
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
          <button type="button" className="btn btn-primary-ui" disabled={printing} onClick={handlePrint}>
            <Printer size={15} strokeWidth={1.75} /> {printing ? 'Menyiapkan…' : 'Cetak / PDF'}
          </button>
        </div>
      </div>

      {summary ? (
        <section
          className="wms-kpi-grid"
          aria-label={isAdmin ? 'Ringkasan Valuasi Gudang' : 'Ringkasan Stok Gudang'}
        >
          <div className="wms-kpi-card">
            <div className="wms-kpi-top">
              <span className="wms-kpi-label">Jenis Barang</span>
            </div>
            <div className="wms-kpi-val num">{formatNumber(summary.total_items)}</div>
            <div className="wms-kpi-note">Total SKU terdaftar</div>
          </div>
          <div className="wms-kpi-card">
            <div className="wms-kpi-top">
              <span className="wms-kpi-label">Total Stok</span>
            </div>
            <div className="wms-kpi-val num">{formatNumber(summary.total_stock)}</div>
            <div className="wms-kpi-note">Unit tersimpan di gudang</div>
          </div>
          {isAdmin ? (
            <>
              <div className="wms-kpi-card">
                <div className="wms-kpi-top">
                  <span className="wms-kpi-label">Nilai Modal (HPP)</span>
                </div>
                <div className="wms-kpi-val num wms-kpi-val-money">
                  {formatMoney(summary.total_inventory_value ?? 0)}
                </div>
                <div className="wms-kpi-note">Akumulasi stok × harga beli</div>
              </div>
              <div className="wms-kpi-card">
                <div className="wms-kpi-top">
                  <span className="wms-kpi-label">Potensi Nilai Jual</span>
                </div>
                <div className="wms-kpi-val is-green num wms-kpi-val-money">
                  {formatMoney(summary.total_potential_revenue ?? 0)}
                </div>
                <div className="wms-kpi-note">Akumulasi stok × harga jual</div>
              </div>
            </>
          ) : (
            <>
              <div className="wms-kpi-card">
                <div className="wms-kpi-top">
                  <span className="wms-kpi-label">Stok Menipis</span>
                </div>
                <div className="wms-kpi-val num">{formatNumber(summary.low_stock_count)}</div>
                <div className="wms-kpi-note">Perlu segera restok</div>
              </div>
              <div className="wms-kpi-card">
                <div className="wms-kpi-top">
                  <span className="wms-kpi-label">Transaksi Hari Ini</span>
                </div>
                <div className="wms-kpi-val num">{formatNumber(summary.today_transactions)}</div>
                <div className="wms-kpi-note">Total mutasi tercatat hari ini</div>
              </div>
            </>
          )}
        </section>
      ) : null}

      <div className="wms-table-card">
        <div className="wms-filter-bar wms-no-print">
          <div className="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div className="wms-tabs" role="tablist" aria-label="Jenis Laporan">
              <button
                type="button"
                role="tab"
                aria-selected={tab === 'inventory'}
                className={`wms-tab-btn ${tab === 'inventory' ? 'is-active' : ''}`}
                onClick={() => setTab('inventory')}
              >
                <FileBarChart2 size={15} />
                <span>{isAdmin ? 'Stok & Valuasi' : 'Laporan Stok'}</span>
              </button>
              <button
                type="button"
                role="tab"
                aria-selected={tab === 'low_stock'}
                className={`wms-tab-btn ${tab === 'low_stock' ? 'is-active' : ''}`}
                onClick={() => setTab('low_stock')}
              >
                <AlertTriangle size={15} />
                <span>Stok Menipis ({formatNumber(summary?.low_stock_count ?? lowRows.length)})</span>
              </button>
              <button
                type="button"
                role="tab"
                aria-selected={tab === 'movements'}
                className={`wms-tab-btn ${tab === 'movements' ? 'is-active' : ''}`}
                onClick={() => setTab('movements')}
              >
                <ArrowLeftRight size={15} />
                <span>Pergerakan Stok</span>
              </button>
            </div>
          </div>

          {tab === 'inventory' ? (
            <div className="wms-toolbar mt-3">
              <div className="field-wrap wms-search-wrap">
                <Search size={16} className="field-icon" />
                <input
                  type="search"
                  className="form-control search-control"
                  placeholder="Cari kode atau nama barang…"
                  value={invSearch}
                  onChange={(e) => {
                    setInvSearch(e.target.value);
                    setInvPage(1);
                  }}
                />
              </div>
              <div className="field-wrap">
                <Tags size={16} className="field-icon" />
                <select
                  className="form-select filter-control"
                  aria-label="Filter kategori"
                  value={invCategory}
                  onChange={(e) => {
                    setInvCategory(e.target.value);
                    setInvPage(1);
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
              <select
                className="form-select w-auto"
                aria-label="Filter status stok"
                value={invStatus}
                onChange={(e) => {
                  setInvStatus(e.target.value);
                  setInvPage(1);
                }}
              >
                <option value="">Semua status</option>
                <option value="ok">Stok aman</option>
                <option value="low">Stok menipis</option>
                <option value="out">Stok habis</option>
              </select>
              <select
                className="form-select w-auto"
                aria-label="Urutkan barang"
                value={invSort}
                onChange={(e) => {
                  setInvSort(e.target.value);
                  setInvPage(1);
                }}
              >
                <option value="name_asc">Nama A → Z</option>
                <option value="stock_asc">Stok paling sedikit</option>
                <option value="stock_desc">Stok terbanyak</option>
                <option value="selling_desc">Harga jual tertinggi</option>
              </select>
            </div>
          ) : null}

          {tab === 'movements' ? (
            <div className="wms-toolbar mt-3">
              <div className="field-wrap wms-search-wrap">
                <Search size={16} className="field-icon" />
                <input
                  type="search"
                  className="form-control search-control"
                  placeholder="Cari barang, catatan, petugas…"
                  value={movSearch}
                  onChange={(e) => {
                    setMovSearch(e.target.value);
                    setMovPage(1);
                  }}
                />
              </div>
              <input
                type="date"
                className="form-control w-auto"
                aria-label="Dari tanggal"
                value={movFrom}
                onChange={(e) => {
                  setMovFrom(e.target.value);
                  setMovPage(1);
                }}
              />
              <input
                type="date"
                className="form-control w-auto"
                aria-label="Sampai tanggal"
                value={movTo}
                onChange={(e) => {
                  setMovTo(e.target.value);
                  setMovPage(1);
                }}
              />
              <select
                className="form-select w-auto"
                aria-label="Filter arah transaksi"
                value={movType}
                onChange={(e) => {
                  setMovType(e.target.value);
                  setMovPage(1);
                }}
              >
                <option value="">Masuk &amp; Keluar</option>
                <option value="in">Stok Masuk</option>
                <option value="out">Stok Keluar</option>
              </select>
              <select
                className="form-select w-auto"
                aria-label="Filter jenis mutasi"
                value={movKind}
                onChange={(e) => {
                  setMovKind(e.target.value);
                  setMovPage(1);
                }}
              >
                <option value="">Semua Jenis</option>
                <option value="regular">Mutasi Biasa</option>
                <option value="opname">Stock Opname</option>
              </select>
            </div>
          ) : null}
        </div>

        <div className="table-responsive">
          {tab === 'inventory' ? (
            <table className="table table-ui align-middle mb-0">
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Nama Barang</th>
                  <th>Kategori</th>
                  <th>Stok</th>
                  <th>Min.</th>
                  <th>Kadaluarsa</th>
                  {isAdmin ? (
                    <>
                      <th className="text-end">Harga Beli</th>
                      <th className="text-end">Nilai Stok (HPP)</th>
                    </>
                  ) : null}
                </tr>
              </thead>
              <tbody>
                {invLoading ? (
                  <SkeletonRows columns={isAdmin ? 8 : 6} rows={6} />
                ) : invRows.length === 0 ? (
                  <EmptyTableRow
                    colSpan={isAdmin ? 8 : 6}
                    icon={<Package size={20} strokeWidth={1.6} />}
                    title="Tidak ada barang"
                    description="Tidak ada data barang yang sesuai dengan filter laporan."
                  />
                ) : (
                  invRows.map((item) => {
                    const stockVal = isAdmin
                      ? Number(item.stock || 0) * Number(item.purchase_price || 0)
                      : 0;
                    const isLow = Number(item.stock) <= Number(item.min_stock);
                    return (
                      <tr key={item.id}>
                        <td>
                          <span className="wms-code-chip num">{item.code}</span>
                        </td>
                        <td>
                          <div className="fw-medium">{item.name}</div>
                          <div className="text-muted small">{item.supplier_name}</div>
                        </td>
                        <td>{item.category_name}</td>
                        <td className="num">
                          <span className={isLow ? 'text-danger fw-semibold' : ''}>
                            {formatNumber(item.stock)} {item.unit}
                          </span>
                        </td>
                        <td className="num">{formatNumber(item.min_stock)}</td>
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
                          <>
                            <td className="num text-end">{formatMoney(item.purchase_price)}</td>
                            <td className="num text-end fw-semibold">{formatMoney(stockVal)}</td>
                          </>
                        ) : null}
                      </tr>
                    );
                  })
                )}
              </tbody>
              {!invLoading && invRows.length > 0 ? (
                <tfoot>
                  <tr className="table-light fw-semibold">
                    <td colSpan={3}>Total ({formatNumber(invRows.length)} barang ditampilkan)</td>
                    <td className="num">{formatNumber(invTotals.totalQty)}</td>
                    <td />
                    <td />
                    {isAdmin ? (
                      <>
                        <td />
                        <td className="num text-end">{formatMoney(invTotals.totalHpp)}</td>
                      </>
                    ) : null}
                  </tr>
                </tfoot>
              ) : null}
            </table>
          ) : null}

          {tab === 'low_stock' ? (
            <table className="table table-ui align-middle mb-0">
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Nama Barang</th>
                  <th>Stok Saat Ini</th>
                  <th>Minimum</th>
                  <th>Kekurangan</th>
                  <th>Supplier &amp; Kontak</th>
                  <th className="wms-no-print">Tindakan</th>
                </tr>
              </thead>
              <tbody>
                {lowLoading ? (
                  <SkeletonRows columns={7} rows={5} />
                ) : lowRows.length === 0 ? (
                  <EmptyTableRow
                    colSpan={7}
                    icon={<Package size={20} strokeWidth={1.6} />}
                    title="Semua stok aman"
                    description="Tidak ada barang yang menyentuh batas minimum stok."
                  />
                ) : (
                  lowRows.map((item) => {
                    const shortage = Math.max(0, Number(item.min_stock) - Number(item.stock));
                    return (
                      <tr key={item.id ?? item.code}>
                        <td>
                          <span className="wms-code-chip num">{item.code}</span>
                        </td>
                        <td className="fw-medium">{item.name}</td>
                        <td className="num text-danger fw-semibold">
                          {formatNumber(item.stock)} {item.unit}
                        </td>
                        <td className="num">
                          {formatNumber(item.min_stock)} {item.unit}
                        </td>
                        <td className="num">
                          {shortage > 0 ? `${formatNumber(shortage)} ${item.unit}` : 'Batas pas'}
                        </td>
                        <td>
                          <div>{item.supplier_name || '–'}</div>
                          {item.supplier_phone ? (
                            <div className="text-muted small num">{item.supplier_phone}</div>
                          ) : null}
                        </td>
                        <td className="wms-no-print">
                          <button
                            type="button"
                            className="wms-inline-action"
                            onClick={() => onStartTransaction({ itemCode: item.code, type: 'in' })}
                          >
                            <Plus size={12} strokeWidth={2} /> Restok
                          </button>
                        </td>
                      </tr>
                    );
                  })
                )}
              </tbody>
              {!lowLoading && lowRows.length > 0 ? (
                <tfoot>
                  <tr className="table-light fw-semibold">
                    <td colSpan={2}>
                      Total ({formatNumber(lowRows.length)} barang menipis)
                    </td>
                    <td className="num">
                      {formatNumber(
                        lowRows.reduce((sum, item) => sum + Number(item.stock || 0), 0),
                      )}
                    </td>
                    <td className="num">
                      {formatNumber(
                        lowRows.reduce((sum, item) => sum + Number(item.min_stock || 0), 0),
                      )}
                    </td>
                    <td className="num">
                      {formatNumber(
                        lowRows.reduce(
                          (sum, item) =>
                            sum + Math.max(0, Number(item.min_stock || 0) - Number(item.stock || 0)),
                          0,
                        ),
                      )}
                    </td>
                    <td colSpan={2} />
                  </tr>
                </tfoot>
              ) : null}
            </table>
          ) : null}

          {tab === 'movements' ? (
            <table className="table table-ui align-middle mb-0">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Barang</th>
                  <th>Jenis</th>
                  <th>Jumlah</th>
                  <th>Perubahan Stok</th>
                  <th>Petugas</th>
                  <th>Catatan</th>
                </tr>
              </thead>
              <tbody>
                {movLoading ? (
                  <SkeletonRows columns={7} rows={6} />
                ) : movRows.length === 0 ? (
                  <EmptyTableRow
                    colSpan={7}
                    icon={<ArrowLeftRight size={20} strokeWidth={1.6} />}
                    title="Belum ada pergerakan stok"
                    description="Ubah rentang tanggal atau filter untuk melihat mutasi lainnya."
                  />
                ) : (
                  movRows.map((tx) => {
                    const isOpname = tx.movement_kind === 'opname';
                    const isIn = tx.type === 'in';
                    return (
                      <tr key={tx.id}>
                        <td className="num">{formatDateId(tx.transaction_date)}</td>
                        <td>
                          <div className="fw-medium">{tx.item_name}</div>
                          <div className="text-muted small num">{tx.item_code}</div>
                        </td>
                        <td>
                          <span
                            className={`pill ${
                              isOpname ? 'pill-opname' : isIn ? 'pill-in' : 'pill-out'
                            }`}
                          >
                            {tx.type_label || (isIn ? 'Masuk' : 'Keluar')}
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
                        <td>{tx.notes || '–'}</td>
                      </tr>
                    );
                  })
                )}
              </tbody>
              {!movLoading && movRows.length > 0 ? (
                <tfoot>
                  <tr className="table-light fw-semibold">
                    <td colSpan={3}>
                      Total ({formatNumber(movRows.length)} transaksi ditampilkan)
                    </td>
                    <td className="num">
                      +{formatNumber(
                        movRows.reduce(
                          (sum, tx) => sum + (tx.type === 'in' ? Number(tx.quantity || 0) : 0),
                          0,
                        ),
                      )}{' '}
                      / −{formatNumber(
                        movRows.reduce(
                          (sum, tx) => sum + (tx.type === 'out' ? Number(tx.quantity || 0) : 0),
                          0,
                        ),
                      )}
                    </td>
                    <td colSpan={3} />
                  </tr>
                </tfoot>
              ) : null}
            </table>
          ) : null}
        </div>

        {tab === 'inventory' ? (
          <div className="wms-table-foot wms-no-print">
            <Pagination pagination={invPagination} onPageChange={setInvPage} />
          </div>
        ) : null}
        {tab === 'movements' ? (
          <div className="wms-table-foot wms-no-print">
            <Pagination pagination={movPagination} onPageChange={setMovPage} />
          </div>
        ) : null}
      </div>
    </div>
  );
}
