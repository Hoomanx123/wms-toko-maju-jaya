import { useCallback, useEffect, useState, type FormEvent } from 'react';
import {
  KeyRound,
  Plus,
  RotateCcw,
  Search,
  ShieldCheck,
  Trash2,
  Users,
  X,
} from 'lucide-react';
import { ConfirmDeleteModal } from '../components/ConfirmDeleteModal';
import { Modal } from '../components/Modal';
import { Pagination } from '../components/Pagination';
import { EmptyTableRow, SkeletonRows } from '../components/TableState';
import { ApiError, apiRequest, buildQuery, formatNumber, showToast } from '../lib/api';
import type { AuthUser, Pagination as PaginationData, UserRole } from '../types';

interface UsersListPayload {
  items: AuthUser[];
  pagination: PaginationData;
}

interface UsersPageProps {
  currentUserId: number;
}

export function UsersPage({ currentUserId }: UsersPageProps) {
  const [users, setUsers] = useState<AuthUser[]>([]);
  const [pagination, setPagination] = useState<PaginationData | null>(null);
  const [page, setPage] = useState(1);
  const [queryInput, setQueryInput] = useState('');
  const [debouncedQuery, setDebouncedQuery] = useState('');
  const [roleFilter, setRoleFilter] = useState('');
  const [loading, setLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<AuthUser | null>(null);
  const [deleting, setDeleting] = useState(false);

  const [createOpen, setCreateOpen] = useState(false);
  const [createName, setCreateName] = useState('');
  const [createEmail, setCreateEmail] = useState('');
  const [createPassword, setCreatePassword] = useState('');
  const [createRole, setCreateRole] = useState<UserRole>('staff');
  const [createError, setCreateError] = useState<string | null>(null);
  const [creating, setCreating] = useState(false);

  const [resetTarget, setResetTarget] = useState<AuthUser | null>(null);
  const [resetPassword, setResetPassword] = useState('');
  const [resetError, setResetError] = useState<string | null>(null);
  const [resetting, setResetting] = useState(false);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setDebouncedQuery(queryInput.trim());
      setPage(1);
    }, 250);
    return () => window.clearTimeout(timer);
  }, [queryInput]);

  const loadUsers = useCallback(
    async (targetPage = page) => {
      setLoading(true);
      setErrorMessage(null);
      try {
        const qs = buildQuery({ q: debouncedQuery, role: roleFilter, page: targetPage });
        const res = await apiRequest<UsersListPayload>(`users?${qs}`);
        setUsers(res.data.items || []);
        setPagination(res.data.pagination);
        setPage(res.data.pagination?.page || targetPage);
      } catch (error) {
        setErrorMessage(error instanceof Error ? error.message : 'Gagal memuat daftar user.');
      } finally {
        setLoading(false);
      }
    },
    [debouncedQuery, page, roleFilter],
  );

  useEffect(() => {
    loadUsers(page);
  }, [debouncedQuery, roleFilter, page, loadUsers]);

  const handleRoleChange = async (user: AuthUser, nextRole: UserRole) => {
    const previousRole = user.role;
    setUsers((prev) =>
      prev.map((u) => (Number(u.id) === Number(user.id) ? { ...u, role: nextRole } : u)),
    );

    try {
      const res = await apiRequest(`users/${user.id}/role`, {
        method: 'POST',
        body: { role: nextRole },
      });
      showToast(res.message || 'Role pengguna berhasil diubah.', 'success');
    } catch (error) {
      setUsers((prev) =>
        prev.map((u) => (Number(u.id) === Number(user.id) ? { ...u, role: previousRole } : u)),
      );
      showToast(error instanceof Error ? error.message : 'Gagal mengubah role.', 'error');
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiRequest(`users/${deleteTarget.id}/delete`, { method: 'POST' });
      setDeleteTarget(null);
      await loadUsers(page);
      showToast(res.message || 'Pengguna berhasil dihapus.', 'success');
    } catch (error) {
      setDeleteTarget(null);
      showToast(error instanceof Error ? error.message : 'Gagal menghapus pengguna.', 'error');
    } finally {
      setDeleting(false);
    }
  };

  const openCreateModal = () => {
    setCreateName('');
    setCreateEmail('');
    setCreatePassword('');
    setCreateRole('staff');
    setCreateError(null);
    setCreateOpen(true);
  };

  const handleCreateSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setCreateError(null);
    setCreating(true);
    try {
      const res = await apiRequest<{ user: AuthUser }>('users', {
        method: 'POST',
        body: {
          name: createName.trim(),
          email: createEmail.trim(),
          password: createPassword,
          role: createRole,
        },
      });
      setCreateOpen(false);
      await loadUsers(1);
      showToast(res.message || 'Pengguna baru berhasil ditambahkan.', 'success');
    } catch (error) {
      setCreateError(error instanceof ApiError ? error.message : 'Gagal menambah pengguna.');
    } finally {
      setCreating(false);
    }
  };

  const openResetModal = (user: AuthUser) => {
    setResetTarget(user);
    setResetPassword('');
    setResetError(null);
  };

  const handleResetSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!resetTarget) return;
    setResetError(null);
    setResetting(true);
    try {
      const res = await apiRequest(`users/${resetTarget.id}/reset-password`, {
        method: 'POST',
        body: { password: resetPassword },
      });
      setResetTarget(null);
      setResetPassword('');
      showToast(res.message || 'Password pengguna berhasil direset.', 'success');
    } catch (error) {
      setResetError(error instanceof ApiError ? error.message : 'Gagal mereset password.');
    } finally {
      setResetting(false);
    }
  };

  const hasFilters = Boolean(queryInput.trim() || roleFilter);
  const resetFilters = () => {
    setQueryInput('');
    setDebouncedQuery('');
    setRoleFilter('');
    setPage(1);
  };

  return (
    <div className="crud-page">
      <div className="wms-page-head">
        <div>
          <h2 className="page-heading">Kelola User</h2>
          <p className="page-sub">
            <span className="num">{pagination ? formatNumber(pagination.total) : '–'}</span> pengguna terdaftar
          </p>
        </div>
        <button type="button" className="btn btn-primary-ui cta-btn" onClick={openCreateModal}>
          <Plus size={16} strokeWidth={1.75} /> Tambah User
        </button>
      </div>

      {errorMessage ? (
        <div className="alert alert-danger mb-0" role="alert">
          {errorMessage}
        </div>
      ) : null}

      <div className="wms-table-card">
        <div className="wms-filter-bar">
          <div className="wms-toolbar">
            <div className="field-wrap wms-search-wrap">
              <Search size={16} className="field-icon" />
              <input
                className="form-control search-control"
                type="search"
                placeholder="Cari nama / email"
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
            <div className="field-wrap">
              <ShieldCheck size={16} className="field-icon" />
              <select
                className="form-select filter-control"
                aria-label="Filter role"
                value={roleFilter}
                onChange={(e) => {
                  setRoleFilter(e.target.value);
                  setPage(1);
                }}
              >
                <option value="">Semua role</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
              </select>
            </div>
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
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Terdaftar</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody data-table-body>
              {loading ? (
                <SkeletonRows columns={6} rows={5} />
              ) : users.length === 0 ? (
                <EmptyTableRow
                  colSpan={6}
                  icon={<Users size={20} strokeWidth={1.6} />}
                  title={hasFilters ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna'}
                  description={
                    hasFilters
                      ? 'Tidak ada akun yang cocok dengan filter nama, email, atau role.'
                      : 'Pengguna baru yang mendaftar akan muncul di daftar ini.'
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
                users.map((user, idx) => {
                  const rowNo =
                    ((pagination?.page || 1) - 1) * (pagination?.per_page || 10) + idx + 1;
                  const isSelf = Number(user.id) === Number(currentUserId);
                  const initial = (user.name.trim()[0] || '?').toUpperCase();

                  return (
                    <tr key={user.id} className={isSelf ? 'wms-self-row' : ''}>
                      <td>{rowNo}</td>
                      <td>
                        <div className="user-cell">
                          <span
                            className={`avatar ${user.role === 'admin' ? 'avatar-admin' : 'avatar-staff'}`}
                          >
                            {initial}
                          </span>
                          <span className="fw-medium">{user.name}</span>
                        </div>
                      </td>
                      <td className="text-muted">{user.email}</td>
                      <td>
                        <span className="fx-role" data-role={user.role}>
                          <select
                            className="form-select form-select-sm user-role"
                            data-role={user.role}
                            aria-label={`Role ${user.name}`}
                            value={user.role}
                            disabled={isSelf}
                            onChange={(e) => handleRoleChange(user, e.target.value as UserRole)}
                          >
                            <option value="admin">Admin</option>
                            <option value="staff">Staff</option>
                          </select>
                        </span>
                      </td>
                      <td className="num">{user.created_at || '-'}</td>
                      <td className="text-nowrap">
                        {isSelf ? (
                          <span className="pill pill-ok">Akun Anda</span>
                        ) : (
                          <>
                            <button
                              type="button"
                              className="icon-btn"
                              aria-label="Reset password"
                              data-tip="Reset Password"
                              onClick={() => openResetModal(user)}
                            >
                              <KeyRound size={15} strokeWidth={1.5} />
                            </button>
                            <button
                              type="button"
                              className="icon-btn icon-btn-danger"
                              aria-label="Hapus"
                              data-tip="Hapus"
                              onClick={() => setDeleteTarget(user)}
                            >
                              <Trash2 size={16} strokeWidth={1.5} />
                            </button>
                          </>
                        )}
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

      <ConfirmDeleteModal
        open={deleteTarget !== null}
        message={`Hapus pengguna${deleteTarget ? ` “${deleteTarget.name}”` : ''}? Tindakan ini tidak dapat dibatalkan.`}
        submitting={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />

      <Modal
        open={createOpen}
        title="Tambah Pengguna Baru"
        onClose={() => !creating && setCreateOpen(false)}
        footer={
          <>
            <button
              type="button"
              className="btn btn-light"
              disabled={creating}
              onClick={() => setCreateOpen(false)}
            >
              Batal
            </button>
            <button
              type="submit"
              form="user-create-form"
              className="btn btn-primary-ui"
              disabled={creating}
            >
              {creating ? 'Menyimpan…' : 'Buat Akun'}
            </button>
          </>
        }
      >
        <form id="user-create-form" onSubmit={handleCreateSubmit} className="d-flex flex-column gap-3">
          {createError ? (
            <div className="alert alert-danger mb-0" role="alert">
              {createError}
            </div>
          ) : null}
          <div>
            <label className="form-label" htmlFor="new-user-name">
              Nama Lengkap
            </label>
            <input
              id="new-user-name"
              type="text"
              className="form-control"
              required
              minLength={3}
              maxLength={100}
              value={createName}
              onChange={(e) => setCreateName(e.target.value)}
            />
          </div>
          <div>
            <label className="form-label" htmlFor="new-user-email">
              Email Login
            </label>
            <input
              id="new-user-email"
              type="email"
              className="form-control"
              required
              value={createEmail}
              onChange={(e) => setCreateEmail(e.target.value)}
            />
          </div>
          <div>
            <label className="form-label" htmlFor="new-user-password">
              Password Awal (minimal 8 karakter)
            </label>
            <input
              id="new-user-password"
              type="password"
              className="form-control"
              required
              minLength={8}
              maxLength={72}
              value={createPassword}
              onChange={(e) => setCreatePassword(e.target.value)}
            />
          </div>
          <div>
            <label className="form-label" htmlFor="new-user-role">
              Role Akses
            </label>
            <select
              id="new-user-role"
              className="form-select"
              value={createRole}
              onChange={(e) => setCreateRole(e.target.value as UserRole)}
            >
              <option value="staff">Staff Gudang</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </form>
      </Modal>

      <Modal
        open={resetTarget !== null}
        title={resetTarget ? `Reset Password: ${resetTarget.name}` : 'Reset Password'}
        onClose={() => !resetting && setResetTarget(null)}
        footer={
          <>
            <button
              type="button"
              className="btn btn-light"
              disabled={resetting}
              onClick={() => setResetTarget(null)}
            >
              Batal
            </button>
            <button
              type="submit"
              form="user-reset-form"
              className="btn btn-primary-ui"
              disabled={resetting}
            >
              {resetting ? 'Menyimpan…' : 'Simpan Password Baru'}
            </button>
          </>
        }
      >
        <form id="user-reset-form" onSubmit={handleResetSubmit} className="d-flex flex-column gap-3">
          {resetError ? (
            <div className="alert alert-danger mb-0" role="alert">
              {resetError}
            </div>
          ) : null}
          <p className="text-muted small mb-0">
            Masukkan password baru untuk akun <strong>{resetTarget?.email}</strong>.
          </p>
          <div>
            <label className="form-label" htmlFor="reset-user-password">
              Password Baru (minimal 8 karakter)
            </label>
            <input
              id="reset-user-password"
              type="password"
              className="form-control"
              required
              minLength={8}
              maxLength={72}
              value={resetPassword}
              onChange={(e) => setResetPassword(e.target.value)}
            />
          </div>
        </form>
      </Modal>
    </div>
  );
}
