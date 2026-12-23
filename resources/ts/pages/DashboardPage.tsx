import { useCallback, useEffect, useMemo, useState, type MouseEvent } from 'react';
import {
  ArrowDown,
  ArrowDownLeft,
  ArrowRight,
  ArrowUpRight,
  BarChart3,
  CalendarClock,
  Check,
  ChevronRight,
  Layers,
  Package,
  Plus,
  RefreshCw,
} from 'lucide-react';
import { EmptyTableRow, SkeletonRows } from '../components/TableState';
import {
  apiRequest,
  appUrl,
  formatDateId,
  formatMoney,
  formatNumber,
  todayIso,
} from '../lib/api';
import {
  formatLiveDate,
  formatLiveGreeting,
  formatLiveTime,
  formatMinuteKey,
} from '../lib/clock';
import { expiryPillClass, expiryStatusLabel } from '../lib/expiry';
import type {
  AuthUser,
  DashboardSummary,
  ExpiringItem,
  LowStockItem,
  PageKey,
  Pagination,
  TransactionDraft,
  TransactionRecord,
  TrendDay,
} from '../types';

interface DashboardPageProps {
  user: AuthUser;
  initialDashboard: DashboardSummary | null;
  onNavigate: (page: PageKey) => void;
  onStartTransaction: (draft: TransactionDraft) => void;
}

interface TransactionsPayload {
  transactions: TransactionRecord[];
  pagination: Pagination;
}

type ActivityFilter = 'all' | 'in' | 'out';

export function DashboardPage({
  user,
  initialDashboard,
  onNavigate,
  onStartTransaction,
}: DashboardPageProps) {
  const [summary, setSummary] = useState<DashboardSummary>(
    initialDashboard ?? {
      total_items: 0,
      total_stock: 0,
      low_stock_count: 0,
      today_transactions: 0,
      low_stock_items: [],
    },
  );
  const [lowStockItems, setLowStockItems] = useState<LowStockItem[]>(
    initialDashboard?.low_stock_items ?? [],
  );
  const [expiringItems, setExpiringItems] = useState<ExpiringItem[]>(
    initialDashboard?.expiring_items ?? [],
  );
  const [activityRows, setActivityRows] = useState<TransactionRecord[]>([]);
  const [activityLoading, setActivityLoading] = useState(true);
  const [activityError, setActivityError] = useState<string | null>(null);
  const [activityFilter, setActivityFilter] = useState<ActivityFilter>('all');
  const [trendDays, setTrendDays] = useState<TrendDay[]>([]);
  const [trendLoading, setTrendLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [now, setNow] = useState<Date>(() => new Date());

  useEffect(() => {
    let lastKey = formatMinuteKey(new Date());
    const timerId = window.setInterval(() => {
      const current = new Date();
      const nextKey = formatMinuteKey(current);
      if (nextKey !== lastKey) {
        lastKey = nextKey;
        setNow(current);
      }
    }, 1000);

    return () => window.clearInterval(timerId);
  }, []);

  const isAdmin = user.role === 'admin';
  const hasValuation = isAdmin && summary.total_inventory_value !== undefined;
  const firstName = useMemo(() => {
    const trimmed = user.name.trim();
    return trimmed ? trimmed.split(/\s+/)[0] : '';
  }, [user.name]);

  const greeting = formatLiveGreeting(now, firstName);
  const todayFormatted = formatLiveDate(now);
  const timeFormatted = formatLiveTime(now);

  const loadSummaryAndLowStock = useCallback(async () => {
    const [sumRes, lowRes, expRes] = await Promise.all([
      apiRequest<Omit<DashboardSummary, 'low_stock_items' | 'expiring_items'>>('items/summary'),
      apiRequest<LowStockItem[]>('items/low-stock'),
      apiRequest<ExpiringItem[]>('items/expiring'),
    ]);
    setSummary({
      ...sumRes.data,
      low_stock_items: lowRes.data,
      expiring_items: expRes.data,
    });
    setLowStockItems(lowRes.data);
    setExpiringItems(expRes.data);
  }, []);

  const loadActivity = useCallback(async () => {
    setActivityLoading(true);
    setActivityError(null);
    try {
      const res = await apiRequest<TransactionsPayload>('transactions?page=1');
      setActivityRows(res.data.transactions || []);
    } catch (error) {
      setActivityError(error instanceof Error ? error.message : 'Gagal memuat aktivitas.');
    } finally {
      setActivityLoading(false);
    }
  }, []);

  const loadTrend = useCallback(async () => {
    setTrendLoading(true);
    try {
      const res = await apiRequest<{ days: TrendDay[] }>('transactions/trend?days=14');
      setTrendDays(res.data.days || []);
    } catch {
      setTrendDays([]);
    } finally {
      setTrendLoading(false);
    }
  }, []);

  useEffect(() => {
    loadActivity();
    loadTrend();
    if (!initialDashboard || initialDashboard.today_in === undefined || initialDashboard.expiring_items === undefined) {
      loadSummaryAndLowStock().catch(() => {});
    }
  }, [initialDashboard, loadActivity, loadSummaryAndLowStock, loadTrend]);

  const handleRefresh = async () => {
    if (refreshing) return;
    setRefreshing(true);
    try {
      await Promise.all([loadSummaryAndLowStock(), loadActivity(), loadTrend()]);
    } finally {
      window.setTimeout(() => setRefreshing(false), 300);
    }
  };

  const trendMax = useMemo(() => {
    let maxVal = 1;
    trendDays.forEach((d) => {
      maxVal = Math.max(maxVal, Number(d.in || 0), Number(d.out || 0));
    });
    return maxVal;
  }, [trendDays]);

  const lowRanked = useMemo(() => {
    return [...lowStockItems].sort((a, b) => {
      const ra = Number(a.stock || 0) / Math.max(1, Number(a.min_stock || 1));
      const rb = Number(b.stock || 0) / Math.max(1, Number(b.min_stock || 1));
      return ra - rb;
    });
  }, [lowStockItems]);

  const lowTop = lowRanked.slice(0, 5);
  const lowMore = Math.max(0, lowRanked.length - lowTop.length);
  const hasLow = summary.low_stock_count > 0;
  const expiredCount = summary.expired_count ?? 0;
  const expiringSoonCount = summary.expiring_soon_count ?? 0;
  const expiryAttentionTotal = expiredCount + expiringSoonCount;

  const flowStats = useMemo(() => {
    const qIn = summary.today_in ?? 0;
    const qOut = summary.today_out ?? 0;
    const total = qIn + qOut;
    const inPct = total > 0 ? Math.round((qIn / total) * 100) : 0;
    const outPct = total > 0 ? 100 - inPct : 0;
    return { inPct, outPct };
  }, [summary.today_in, summary.today_out]);

  const filteredActivity = useMemo(
    () =>
      activityFilter === 'all'
        ? activityRows
        : activityRows.filter((row) => row.type === activityFilter),
    [activityFilter, activityRows],
  );

  const segIndex = activityFilter === 'all' ? 0 : activityFilter === 'in' ? 1 : 2;
  const today = todayIso();

  const handleTxNav = (event: MouseEvent<HTMLAnchorElement>) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
      return;
    }
    event.preventDefault();
    onNavigate('transactions');
  };

  return (
    <div className="dash" data-dashboard>
      <header className="dash-head">
        <div>
          <h1 className="dash-title">{greeting}</h1>
          <p className="dash-date dash-clock">
            {todayFormatted} · <span className="dash-clock-time">{timeFormatted}</span>
          </p>
        </div>
        <a href={appUrl('transactions/page')} className="btn btn-primary-ui cta-btn" onClick={handleTxNav}>
          <Plus size={16} strokeWidth={1.75} /> Catat transaksi
        </a>
      </header>

      <section className="wms-kpi-grid" aria-label="Ringkasan gudang">
        <div className="wms-kpi-card">
          <div className="wms-kpi-top">
            <span className="wms-kpi-label">Total Jenis Barang</span>
            <span className="wms-kpi-icon is-blue" aria-hidden="true">
              <Package size={17} strokeWidth={1.75} />
            </span>
          </div>
          <div className="wms-kpi-val" data-count>
            {formatNumber(summary.total_items)}
          </div>
          <div className="wms-kpi-note">SKU aktif di gudang</div>
        </div>

        <div className="wms-kpi-card">
          <div className="wms-kpi-top">
            <span className="wms-kpi-label">Total Stok Tersimpan</span>
            <span className="wms-kpi-icon" aria-hidden="true">
              <Layers size={17} strokeWidth={1.75} />
            </span>
          </div>
          <div className="wms-kpi-val">{formatNumber(summary.total_stock)}</div>
          <div className="wms-kpi-note">
            {hasValuation ? (
              <>
                Nilai modal{' '}
                <strong className="num text-dark">
                  {formatMoney(summary.total_inventory_value ?? 0)}
                </strong>
              </>
            ) : (
              'Total unit di gudang'
            )}
          </div>
        </div>

        <div className="wms-kpi-card">
          <div className="wms-kpi-top">
            <span className="wms-kpi-label">Masuk Hari Ini</span>
            <span className="wms-kpi-icon is-green" aria-hidden="true">
              <ArrowDownLeft size={17} strokeWidth={1.75} />
            </span>
          </div>
          <div className="wms-kpi-val is-green" data-kpi="in">
            {summary.today_in === undefined ? '–' : `+${formatNumber(summary.today_in)}`}
          </div>
          <div className="wms-kpi-note">Unit diterima hari ini</div>
        </div>

        <div className="wms-kpi-card">
          <div className="wms-kpi-top">
            <span className="wms-kpi-label">Keluar Hari Ini</span>
            <span className="wms-kpi-icon is-amber" aria-hidden="true">
              <ArrowUpRight size={17} strokeWidth={1.75} />
            </span>
          </div>
          <div className="wms-kpi-val" data-kpi="out">
            {summary.today_out === undefined ? '–' : formatNumber(summary.today_out)}
          </div>
          <div className="wms-kpi-note">
            Dari <span className="num">{formatNumber(summary.today_transactions)}</span> transaksi hari ini
          </div>
        </div>
      </section>

      <div className="dash-grid">
        <section className="panel panel-alert" aria-labelledby="reorder-title">
                  {hasLow ? <div className="hazard" aria-hidden="true" /> : null}

                  <div className="alert-head">
                    <div>
                      <h2 className="panel-title" id="reorder-title">
                        Perlu dipesan ulang
                      </h2>
                      <p className="panel-sub">Stok sudah mencapai batas minimum atau habis</p>
                    </div>
                    <div className="text-end flex-shrink-0">
                      <p className={`alert-count ${hasLow ? 'is-hot' : ''}`} data-count>
                        {formatNumber(summary.low_stock_count)}
                      </p>
                      <span className="alert-count-label">barang</span>
                    </div>
                  </div>

                  {lowTop.length === 0 ? (
                    <div className="all-clear">
                      <span className="tick">
                        <Check size={20} strokeWidth={1.75} />
                      </span>
                      <strong>Semua stok aman</strong>
                      Barang yang mencapai batas minimum akan muncul di sini.
                    </div>
                  ) : (
                    <>
                      <ul className="reorder">
                        {lowTop.map((row, idx) => {
                          const stock = Number(row.stock || 0);
                          const min = Number(row.min_stock || 0);
                          const pct = Math.min(100, Math.round((stock / Math.max(1, min)) * 100));
                          const short = Math.max(0, min - stock);

                          return (
                            <li key={`${row.code}-${idx}`}>
                              <div className="reorder-row-top">
                                <span className="nm">
                                  {row.name}
                                  <small className="num">{row.code}</small>
                                </span>
                                <div className="reorder-row-meta">
                                  <span className="qty">
                                    {stock === 0 ? (
                                      <span className="short">Habis</span>
                                    ) : (
                                      <>
                                        <b className="num">{stock}</b> / <span className="num">{min}</span>{' '}
                                        {row.unit}
                                        {short > 0 ? (
                                          <span className="short"> (kurang {short})</span>
                                        ) : null}
                                      </>
                                    )}
                                  </span>
                                  <button
                                    type="button"
                                    className="wms-inline-action"
                                    onClick={() => onStartTransaction({ itemCode: row.code, type: 'in' })}
                                  >
                                    <Plus size={12} strokeWidth={2} /> Restok
                                  </button>
                                </div>
                              </div>
                              <div
                                className="wms-progress-track"
                                role="img"
                                aria-label={`Stok ${stock} dari minimum ${min}`}
                              >
                                <div
                                  className={`wms-progress-fill ${pct <= 50 ? 'is-crit' : ''}`}
                                  style={{ width: `${stock > 0 ? Math.max(8, pct) : 0}%` }}
                                />
                              </div>
                            </li>
                          );
                        })}
                      </ul>
                      <div className="alert-foot">
                        <a href="#stok-menipis" className="link-arrow">
                          {lowMore > 0
                            ? `Lihat ${lowMore} barang lain di tabel bawah`
                            : 'Lihat tabel lengkap'}
                          <ArrowDown size={14} strokeWidth={1.5} />
                        </a>
                      </div>
                    </>
                  )}
                </section>

        <section className="panel ledger" aria-labelledby="ledger-title">
                  <div className="panel-head">
                    <div>
                      <h2 className="panel-title" id="ledger-title">
                        Arus stok & aksi cepat
                      </h2>
                      <p className="panel-sub">Perbandingan masuk dan keluar hari ini</p>
                    </div>
                  </div>

                  <div className="flow-wrap flow-wrap-flush">
                    <div className="flow" role="img" aria-label="Perbandingan barang masuk dan keluar hari ini">
                      <span
                        className="flow-in"
                        style={{ '--p': flowStats.inPct / 100 } as React.CSSProperties}
                      />
                      <span
                        className="flow-out"
                        style={{ '--p': flowStats.outPct / 100 } as React.CSSProperties}
                      />
                    </div>
                    <div className="flow-legend">
                      <span className="k-in">
                        Masuk <b className="num">{flowStats.inPct}%</b>
                      </span>
                      <span className="k-out">
                        Keluar <b className="num">{flowStats.outPct}%</b>
                      </span>
                    </div>
                  </div>

                  <div className="wms-quick-actions">
                    <button
                      type="button"
                      className="wms-quick-btn"
                      onClick={() => onStartTransaction({ type: 'in' })}
                    >
                      <span className="wms-quick-btn-left">
                        <span className="wms-quick-ico is-in">
                          <ArrowDownLeft size={16} strokeWidth={1.75} />
                        </span>
                        <span>Catat Barang Masuk</span>
                      </span>
                      <ChevronRight size={15} className="text-muted" />
                    </button>

                    <button
                      type="button"
                      className="wms-quick-btn"
                      onClick={() => onStartTransaction({ type: 'out' })}
                    >
                      <span className="wms-quick-btn-left">
                        <span className="wms-quick-ico is-out">
                          <ArrowUpRight size={16} strokeWidth={1.75} />
                        </span>
                        <span>Catat Barang Keluar</span>
                      </span>
                      <ChevronRight size={15} className="text-muted" />
                    </button>

                    <button
                      type="button"
                      className="wms-quick-btn"
                      onClick={() => onNavigate('items')}
                    >
                      <span className="wms-quick-btn-left">
                        <span className="wms-quick-ico is-items">
                          <Package size={16} strokeWidth={1.75} />
                        </span>
                        <span>Lihat Daftar Barang</span>
                      </span>
                      <ChevronRight size={15} className="text-muted" />
                    </button>
                  </div>
                </section>
      </div>

      <section className="panel panel-wide" aria-labelledby="expiry-title">
        <div className="panel-head">
          <div>
            <h2 className="panel-title d-flex align-items-center gap-2" id="expiry-title">
              <CalendarClock size={17} strokeWidth={1.75} className={expiredCount > 0 ? 'expiry-head-icon is-expired' : 'expiry-head-icon'} />
              <span>Peringatan kadaluarsa</span>
            </h2>
            <p className="panel-sub">Barang yang sudah kadaluarsa atau akan jatuh tempo dalam 30 hari</p>
          </div>
          <div className="d-flex flex-wrap align-items-center gap-2">
            <span className={`pill ${expiredCount > 0 ? 'pill-low' : 'pill-ok'}`}>
              Kadaluarsa: <span className="num">{formatNumber(expiredCount)}</span>
            </span>
            <span className={`pill ${expiringSoonCount > 0 ? 'pill-expiring' : 'pill-ok'}`}>
              Segera: <span className="num">{formatNumber(expiringSoonCount)}</span>
            </span>
          </div>
        </div>

        {expiryAttentionTotal === 0 && expiringItems.length === 0 ? (
          <div className="expiry-empty">
            <Check size={16} strokeWidth={2} className="text-success flex-shrink-0" />
            <span>Tidak ada barang yang kadaluarsa atau mendekati jatuh tempo dalam 30 hari.</span>
          </div>
        ) : (
          <ul className="expiry-list">
            {expiringItems.slice(0, 5).map((item, idx) => (
              <li key={`${item.code}-${idx}`} className="expiry-row">
                <div className="min-w-0">
                  <div className="d-flex flex-wrap align-items-center gap-2">
                    <span className="wms-code-chip num">{item.code}</span>
                    <span className="fw-semibold text-truncate">{item.name}</span>
                  </div>
                  <div className="text-muted small mt-1">
                    Stok <span className="num">{formatNumber(item.stock)}</span> {item.unit}
                    {item.supplier_name ? ` · ${item.supplier_name}` : ''}
                  </div>
                </div>
                <div className="expiry-row-right">
                  <span className="num small text-muted text-nowrap">
                    {item.expired_at ? formatDateId(item.expired_at) : '-'}
                  </span>
                  <span className={`pill ${expiryPillClass(item.expiry_status)}`}>
                    {expiryStatusLabel(item.expiry_status, item.days_until_expiry)}
                  </span>
                </div>
              </li>
            ))}
          </ul>
        )}

        <div className="panel-foot">
          <a
            href={appUrl('items/page')}
            className="link-arrow"
            onClick={(event) => {
              if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
              }
              event.preventDefault();
              onNavigate('items');
            }}
          >
            Kelola data barang <ArrowRight size={14} strokeWidth={1.5} />
          </a>
        </div>
      </section>

      <section className="panel panel-wide" aria-labelledby="trend-title">
        <div className="panel-head">
          <div>
            <h2 className="panel-title d-flex align-items-center gap-2" id="trend-title">
              <BarChart3 size={17} strokeWidth={1.75} className="text-primary" />
              <span>Tren Pergerakan Stok (14 Hari Terakhir)</span>
            </h2>
            <p className="panel-sub">
              {hasValuation ? (
                <>
                  Nilai persediaan HPP{' '}
                  <strong className="num text-dark">
                    {formatMoney(summary.total_inventory_value ?? 0)}
                  </strong>{' '}
                  · Potensi jual{' '}
                  <strong className="num wms-val-green">
                    {formatMoney(summary.total_potential_revenue ?? 0)}
                  </strong>
                </>
              ) : (
                'Volume barang masuk dan keluar per hari'
              )}
            </p>
          </div>
          <div className="wms-trend-legend">
            <span>
              <span className="wms-trend-dot is-in" />
              Masuk
            </span>
            <span>
              <span className="wms-trend-dot is-out" />
              Keluar
            </span>
          </div>
        </div>

        <div className="wms-trend-wrap">
          {trendLoading ? (
            <div className="text-muted small py-4 text-center">Memuat grafik tren…</div>
          ) : (
            <div className="wms-trend-chart" role="img" aria-label="Grafik tren masuk dan keluar 14 hari">
              {trendDays.map((day) => {
                const inPct = day.in > 0 ? Math.max(8, Math.round((day.in / trendMax) * 100)) : 2;
                const outPct =
                  day.out > 0 ? Math.max(8, Math.round((day.out / trendMax) * 100)) : 2;
                const label = day.date.slice(8, 10) + '/' + day.date.slice(5, 7);
                return (
                  <div
                    key={day.date}
                    className="wms-trend-col"
                    title={`${formatDateId(day.date)}: Masuk ${formatNumber(day.in)}, Keluar ${formatNumber(day.out)}`}
                  >
                    <div className="wms-trend-bars">
                      <span className="wms-trend-bar is-in" style={{ height: `${inPct}%` }} />
                      <span className="wms-trend-bar is-out" style={{ height: `${outPct}%` }} />
                    </div>
                    <span className="wms-trend-lbl num">{label}</span>
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </section>

      <section className="panel panel-wide" aria-labelledby="activity-title">
        <div className="panel-head">
          <div>
            <h2 className="panel-title" id="activity-title">
              Aktivitas transaksi terbaru
            </h2>
            <p className="panel-sub">
              <span className="num">{formatNumber(summary.today_transactions)}</span> transaksi tercatat hari ini
            </p>
          </div>
          <div className="head-tools">
            <div className="seg" data-idx={segIndex} role="group" aria-label="Filter jenis transaksi">
              <span className="seg-thumb" aria-hidden="true" />
              {(['all', 'in', 'out'] as ActivityFilter[]).map((key) => (
                <button
                  key={key}
                  type="button"
                  className={activityFilter === key ? 'is-active' : ''}
                  onClick={() => setActivityFilter(key)}
                >
                  {key === 'all' ? 'Semua' : key === 'in' ? 'Masuk' : 'Keluar'}
                </button>
              ))}
            </div>
            <button
              type="button"
              className={`icon-action ${refreshing ? 'is-spinning' : ''}`}
              aria-label="Muat ulang data"
              title="Muat ulang data"
              onClick={handleRefresh}
            >
              <RefreshCw size={15} strokeWidth={1.5} />
            </button>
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
              </tr>
            </thead>
            <tbody data-activity-body>
              {activityLoading ? (
                <SkeletonRows columns={5} rows={4} />
              ) : activityError ? (
                <EmptyTableRow
                  colSpan={5}
                  title="Gagal memuat aktivitas"
                  description={activityError}
                  action={
                    <button type="button" className="btn-soft" onClick={handleRefresh}>
                      <RefreshCw size={14} /> Muat ulang
                    </button>
                  }
                />
              ) : filteredActivity.length === 0 ? (
                <EmptyTableRow
                  colSpan={5}
                  title={activityRows.length > 0 ? 'Tidak ada transaksi untuk filter ini' : 'Belum ada transaksi'}
                  description={
                    activityRows.length > 0
                      ? 'Ubah filter jenis transaksi untuk melihat riwayat lainnya.'
                      : 'Catat barang masuk atau keluar pertama Anda untuk mulai memantau mutasi.'
                  }
                  action={
                    activityRows.length > 0 ? (
                      <button
                        type="button"
                        className="wms-reset-btn"
                        onClick={() => setActivityFilter('all')}
                      >
                        Tampilkan semua
                      </button>
                    ) : (
                      <a href={appUrl('transactions/page')} className="btn-soft" onClick={handleTxNav}>
                        <Plus size={14} /> Catat transaksi pertama
                      </a>
                    )
                  }
                />
              ) : (
                filteredActivity.map((tx) => {
                  const isIn = tx.type === 'in';
                  const isOpname = tx.movement_kind === 'opname';
                  const isToday = tx.transaction_date === today;

                  return (
                    <tr key={tx.id}>
                      <td className="num">
                        {formatDateId(tx.transaction_date)}
                        {isToday ? <span className="act-today">Hari ini</span> : null}
                      </td>
                      <td>
                        <div className="fw-medium">{tx.item_name}</div>
                        <div className="cell-sub num">{tx.item_code}</div>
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
                      <td>
                        <span className={`act-qty ${isIn ? 'is-in' : ''}`}>
                          {isIn ? '+' : '−'}
                          {tx.quantity}
                          <small>{tx.unit}</small>
                        </span>
                      </td>
                      <td>{tx.user_name}</td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>

        <div className="panel-foot">
          <a href={appUrl('transactions/page')} className="link-arrow" onClick={handleTxNav}>
            Lihat semua transaksi <ArrowRight size={14} strokeWidth={1.5} />
          </a>
        </div>
      </section>

      <section className="panel panel-wide" id="stok-menipis" aria-labelledby="low-title">
        <div className="panel-head">
          <div>
            <h2 className="panel-title" id="low-title">
              Peringatan stok menipis
            </h2>
            <p className="panel-sub">Daftar lengkap barang yang perlu dipesan ulang</p>
          </div>
          <span className={`count-flag num ${hasLow ? '' : 'is-zero'}`}>
            {formatNumber(summary.low_stock_count)}
          </span>
        </div>

        <div className="table-responsive">
          <table className="table table-ui align-middle mb-0 tbl-center-3-5">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Satuan</th>
                <th>Stok</th>
                <th>Stok Minimum</th>
                <th>Supplier</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              {lowStockItems.length === 0 ? (
                <tr>
                  <td colSpan={7} className="p-0">
                    <div className="all-clear">
                      <span className="tick">
                        <Check size={20} strokeWidth={1.75} />
                      </span>
                      <strong>Semua stok aman</strong>
                      Belum ada barang yang mencapai batas minimum.
                    </div>
                  </td>
                </tr>
              ) : (
                lowStockItems.map((item, idx) => (
                  <tr key={`${item.code}-${idx}`}>
                    <td>
                      <span className="wms-code-chip num">{item.code || '-'}</span>
                    </td>
                    <td className="fw-medium">{item.name || '-'}</td>
                    <td>{item.unit || '-'}</td>
                    <td>
                      <span className="stock-pill num">{item.stock ?? 0}</span>
                    </td>
                    <td className="num">{item.min_stock ?? 0}</td>
                    <td>{item.supplier_name || '-'}</td>
                    <td>
                      <button
                        type="button"
                        className="wms-inline-action"
                        onClick={() => onStartTransaction({ itemCode: item.code, type: 'in' })}
                      >
                        <Plus size={12} strokeWidth={2} /> Restok
                      </button>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
