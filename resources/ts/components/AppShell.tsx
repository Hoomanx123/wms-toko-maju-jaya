import { useEffect, useState, type MouseEvent, type ReactNode } from 'react';
import {
  ArrowLeftRight,
  ChevronRight,
  FileBarChart2,
  LayoutGrid,
  LogOut,
  Menu,
  Moon,
  Package,
  Sun,
  Tags,
  Truck,
  UserCog,
  Users,
} from 'lucide-react';
import { apiRequest, appUrl, showToast } from '../lib/api';
import { useTheme } from '../lib/theme';
import type { AuthUser, PageKey } from '../types';

interface NavItemConfig {
  key: PageKey;
  path: string;
  label: string;
  icon: typeof LayoutGrid;
}

const MAIN_NAV: NavItemConfig[] = [
  { key: 'dashboard', path: 'dashboard', label: 'Dashboard', icon: LayoutGrid },
  { key: 'items', path: 'items/page', label: 'Data Barang', icon: Package },
  { key: 'transactions', path: 'transactions/page', label: 'Transaksi Stok', icon: ArrowLeftRight },
  { key: 'reports', path: 'reports/page', label: 'Laporan', icon: FileBarChart2 },
  { key: 'profile', path: 'profile/page', label: 'Profil Saya', icon: UserCog },
];

const ADMIN_NAV: NavItemConfig[] = [
  { key: 'categories', path: 'categories/page', label: 'Kategori', icon: Tags },
  { key: 'suppliers', path: 'suppliers/page', label: 'Supplier', icon: Truck },
  { key: 'users', path: 'users/page', label: 'Kelola User', icon: Users },
];

interface AppShellProps {
  activePage: PageKey;
  title: string;
  user: AuthUser;
  navigating?: boolean;
  onNavigate: (page: PageKey) => void;
  children: ReactNode;
}

export function AppShell({
  activePage,
  title,
  user,
  navigating = false,
  onNavigate,
  children,
}: AppShellProps) {
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [avatarBroken, setAvatarBroken] = useState(false);
  const { theme, toggleTheme } = useTheme();
  const isDark = theme === 'dark';

  const isAdmin = user.role === 'admin';
  const initial = (user.name.trim()[0] || 'P').toUpperCase();
  const avatarUrl = !avatarBroken && user.avatar_url ? user.avatar_url : null;

  useEffect(() => {
    setAvatarBroken(false);
  }, [user.avatar_url]);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 4);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setSidebarOpen(false);
      }
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, []);

  const handleLinkClick = (event: MouseEvent<HTMLAnchorElement>, page: PageKey) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
      return;
    }
    event.preventDefault();
    setSidebarOpen(false);
    onNavigate(page);
  };

  const handleLogout = async () => {
    setLoggingOut(true);
    try {
      await apiRequest('logout', { method: 'POST', skipAuthRedirect: true });
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Logout gagal.', 'error');
    } finally {
      window.location.assign(appUrl('login'));
    }
  };

  const renderNavLink = (item: NavItemConfig) => {
    const Icon = item.icon;
    const isActive = activePage === item.key;

    return (
      <a
        key={item.key}
        href={appUrl(item.path)}
        className={`nav-link ${isActive ? 'is-active' : ''}`}
        aria-current={isActive ? 'page' : undefined}
        onClick={(event) => handleLinkClick(event, item.key)}
      >
        <Icon size={17} strokeWidth={1.5} />
        <span>{item.label}</span>
      </a>
    );
  };

  return (
    <>
      <div className={`nav-progress ${navigating ? 'is-running' : ''}`} aria-hidden="true" />

      <div className="app-shell">
        {sidebarOpen ? (
          <div className="app-overlay" onClick={() => setSidebarOpen(false)} aria-hidden="true" />
        ) : null}

        <aside className={`sidebar ${sidebarOpen ? 'is-open' : ''}`}>
          <a
            href={appUrl('dashboard')}
            className="brand brand-logo-link brand-lockup-light"
            aria-label="Maju Jaya — Warehouse Management System"
            onClick={(event) => handleLinkClick(event, 'dashboard')}
          >
            <img
              src={appUrl('brand/logo-mark-light.svg')}
              alt=""
              className="brand-mark-img"
            />
            <span className="brand-wordmark">
              <span className="brand-wordmark-title">MAJU JAYA</span>
              <span className="brand-wordmark-sub">WAREHOUSE MANAGEMENT SYSTEM</span>
            </span>
          </a>

          <nav aria-label="Menu utama">
            <div className="nav-group">{MAIN_NAV.map(renderNavLink)}</div>

            {isAdmin ? (
              <>
                <div className="nav-label">Menu Admin</div>
                <div className="nav-group">{ADMIN_NAV.map(renderNavLink)}</div>
              </>
            ) : null}
          </nav>

          <button
            type="button"
            className="side-user side-user-btn"
            title="Buka Profil Saya"
            onClick={() => {
              setSidebarOpen(false);
              onNavigate('profile');
            }}
          >
            <span className={`side-avatar ${avatarUrl ? 'has-image' : ''}`}>
              {avatarUrl ? (
                <img
                  src={avatarUrl}
                  alt=""
                  className="avatar-img"
                  onError={() => setAvatarBroken(true)}
                />
              ) : (
                initial
              )}
            </span>
            <span className="side-text">
              <span className="side-name">{user.name}</span>
              <span className="side-role">{isAdmin ? 'Admin' : 'Staff Gudang'}</span>
            </span>
          </button>
        </aside>

        <div className="app-main">
          <header className={`topbar ${scrolled ? 'is-scrolled' : ''}`}>
            <div className="topbar-left">
              <button
                type="button"
                className="menu-toggle"
                aria-label="Buka menu"
                onClick={() => setSidebarOpen((open) => !open)}
              >
                <Menu size={16} strokeWidth={1.5} />
              </button>
              <div className="crumb">
                <span>WMS</span>
                <ChevronRight size={14} strokeWidth={1.5} />
                <strong>{title}</strong>
              </div>
            </div>

            <div className="topbar-right">
              <button
                type="button"
                className="theme-toggle-btn"
                aria-label={isDark ? 'Aktifkan mode terang' : 'Aktifkan mode malam'}
                aria-pressed={isDark}
                title={isDark ? 'Mode terang' : 'Mode malam'}
                onClick={toggleTheme}
              >
                {isDark ? <Sun size={16} strokeWidth={1.75} /> : <Moon size={16} strokeWidth={1.75} />}
              </button>

              <button
                type="button"
                className="topbar-user topbar-user-btn"
                title={`Profil ${user.name} (${isAdmin ? 'Admin' : 'Staff Gudang'})`}
                onClick={() => {
                  setSidebarOpen(false);
                  onNavigate('profile');
                }}
              >
                <span
                  className={`topbar-user-avatar ${isAdmin ? 'avatar-admin' : 'avatar-staff'} ${
                    avatarUrl ? 'has-image' : ''
                  }`}
                >
                  {avatarUrl ? (
                    <img
                      src={avatarUrl}
                      alt=""
                      className="avatar-img"
                      onError={() => setAvatarBroken(true)}
                    />
                  ) : (
                    initial
                  )}
                </span>
                <span className="topbar-user-name">{user.name}</span>
                <span className={`topbar-role-tag ${isAdmin ? 'is-admin' : 'is-staff'}`}>
                  {isAdmin ? 'Admin' : 'Staff'}
                </span>
              </button>

              <button
                type="button"
                className="btn-logout"
                disabled={loggingOut}
                onClick={handleLogout}
              >
                <LogOut size={15} strokeWidth={1.5} />
                <span>{loggingOut ? 'Keluar…' : 'Logout'}</span>
              </button>
            </div>
          </header>

          <main className="app-content">{children}</main>
        </div>
      </div>
    </>
  );
}
