import { Suspense, lazy, useCallback, useEffect, useState } from 'react';
import { AppShell } from './components/AppShell';
import { appUrl, getBootstrap, showToast } from './lib/api';
import { AuthPage } from './pages/AuthPage';
import { DashboardPage } from './pages/DashboardPage';
import type { AuthUser, PageKey, TransactionDraft } from './types';

const ItemsPage = lazy(() => import('./pages/ItemsPage').then((m) => ({ default: m.ItemsPage })));
const TransactionsPage = lazy(() =>
  import('./pages/TransactionsPage').then((m) => ({ default: m.TransactionsPage })),
);
const ReportsPage = lazy(() =>
  import('./pages/ReportsPage').then((m) => ({ default: m.ReportsPage })),
);
const ProfilePage = lazy(() =>
  import('./pages/ProfilePage').then((m) => ({ default: m.ProfilePage })),
);
const MasterDataPage = lazy(() =>
  import('./pages/MasterDataPage').then((m) => ({ default: m.MasterDataPage })),
);
const UsersPage = lazy(() => import('./pages/UsersPage').then((m) => ({ default: m.UsersPage })));

const PAGE_META: Record<PageKey, { path: string; title: string; adminOnly?: boolean }> = {
  login: { path: 'login', title: 'Login' },
  register: { path: 'register', title: 'Register' },
  dashboard: { path: 'dashboard', title: 'Dashboard Gudang' },
  items: { path: 'items/page', title: 'Data Barang' },
  transactions: { path: 'transactions/page', title: 'Transaksi Stok' },
  reports: { path: 'reports/page', title: 'Laporan Gudang' },
  profile: { path: 'profile/page', title: 'Profil Saya' },
  categories: { path: 'categories/page', title: 'Kategori', adminOnly: true },
  suppliers: { path: 'suppliers/page', title: 'Supplier', adminOnly: true },
  users: { path: 'users/page', title: 'Kelola User', adminOnly: true },
};

function pageFromPathname(pathname: string, baseUrl: string): PageKey | null {
  const basePath = new URL(baseUrl, window.location.origin).pathname.replace(/\/+$/, '');
  const rel = pathname.startsWith(basePath)
    ? pathname.slice(basePath.length).replace(/^\/+/, '')
    : pathname.replace(/^\/+/, '');
  const normalized = rel.replace(/^index\.php\/?/, '').replace(/\/+$/, '');

  const match = (Object.entries(PAGE_META) as [PageKey, { path: string }][]).find(
    ([, meta]) => meta.path === normalized,
  );
  return match ? match[0] : null;
}

export function App() {
  const bootstrap = getBootstrap();
  const [page, setPage] = useState<PageKey>(bootstrap.page);
  const [currentUser, setCurrentUser] = useState<AuthUser | null>(bootstrap.user);
  const [navigating, setNavigating] = useState(false);
  const [txDraft, setTxDraft] = useState<TransactionDraft | null>(null);

  const user = currentUser;
  const isAdmin = user?.role === 'admin';

  useEffect(() => {
    const appEl = document.getElementById('app');
    if (appEl) {
      appEl.dataset.uiPage = page;
    }
    document.title = `${PAGE_META[page]?.title ?? 'WMS'} | Toko Maju Jaya`;
  }, [page]);

  useEffect(() => {
    if (!user) return;
    if (bootstrap.flash?.success) {
      showToast(bootstrap.flash.success, 'success');
    }
    const flashErr =
      bootstrap.flash?.error ||
      (bootstrap.flash?.errors?.length ? bootstrap.flash.errors.join(' ') : '');
    if (flashErr) {
      showToast(flashErr, 'error');
    }
  }, [bootstrap.flash, user]);

  useEffect(() => {
    const onPopState = () => {
      const detected = pageFromPathname(window.location.pathname, bootstrap.baseUrl);
      if (!detected) return;
      if (PAGE_META[detected].adminOnly && !isAdmin) {
        showToast('Halaman ini hanya dapat diakses Admin.', 'error');
        setPage('dashboard');
        return;
      }
      setPage(detected);
    };
    window.addEventListener('popstate', onPopState);
    return () => window.removeEventListener('popstate', onPopState);
  }, [bootstrap.baseUrl, isAdmin]);

  const navigate = useCallback(
    (nextPage: PageKey) => {
      if (nextPage === page) return;

      const meta = PAGE_META[nextPage];
      if (meta.adminOnly && !isAdmin) {
        showToast('Halaman ini hanya dapat diakses Admin.', 'error');
        return;
      }

      if (nextPage !== 'transactions') {
        setTxDraft(null);
      }

      setNavigating(true);
      window.history.pushState({ page: nextPage }, '', appUrl(meta.path, bootstrap.baseUrl));
      setPage(nextPage);
      window.scrollTo({ top: 0, behavior: 'auto' });
      window.setTimeout(() => setNavigating(false), 180);
    },
    [bootstrap.baseUrl, isAdmin, page],
  );

  const startTransaction = useCallback(
    (draft: TransactionDraft) => {
      setTxDraft(draft);
      navigate('transactions');
    },
    [navigate],
  );

  if (page === 'login' || page === 'register' || !user) {
    const authMode = page === 'register' ? 'register' : 'login';
    return (
      <AuthPage
        mode={authMode}
        flash={bootstrap.flash}
        registrationOpen={bootstrap.registrationOpen ?? false}
        onSwitchMode={(nextMode) => navigate(nextMode)}
      />
    );
  }

  return (
    <AppShell
      activePage={page}
      title={PAGE_META[page].title}
      user={user}
      navigating={navigating}
      onNavigate={navigate}
    >
      <Suspense fallback={<div className="p-4 text-muted small">Memuat halaman…</div>}>
        {page === 'dashboard' ? (
          <DashboardPage
            user={user}
            initialDashboard={bootstrap.dashboard}
            onNavigate={navigate}
            onStartTransaction={startTransaction}
          />
        ) : null}
        {page === 'items' ? (
          <ItemsPage isAdmin={isAdmin} onStartTransaction={startTransaction} />
        ) : null}
        {page === 'transactions' ? (
          <TransactionsPage
            isAdmin={isAdmin}
            draft={txDraft}
            onConsumeDraft={() => setTxDraft(null)}
          />
        ) : null}
        {page === 'reports' ? (
          <ReportsPage isAdmin={isAdmin} onStartTransaction={startTransaction} />
        ) : null}
        {page === 'profile' ? (
          <ProfilePage user={user} onUserUpdated={(updated) => setCurrentUser(updated)} />
        ) : null}
        {page === 'categories' ? <MasterDataPage kind="categories" /> : null}
        {page === 'suppliers' ? <MasterDataPage kind="suppliers" /> : null}
        {page === 'users' ? <UsersPage currentUserId={user.id} /> : null}
      </Suspense>
    </AppShell>
  );
}
