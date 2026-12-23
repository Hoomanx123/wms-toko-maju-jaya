import { useEffect, useState, type FormEvent } from 'react';
import { Eye, EyeOff, KeyRound, ShieldCheck, UserCheck } from 'lucide-react';
import { ApiError, apiRequest, showToast } from '../lib/api';
import type { AuthUser } from '../types';

interface ProfilePageProps {
  user: AuthUser;
  onUserUpdated: (user: AuthUser) => void;
}

export function ProfilePage({ user, onUserUpdated }: ProfilePageProps) {
  const [name, setName] = useState(user.name);
  const [savingProfile, setSavingProfile] = useState(false);

  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [newPasswordConfirm, setNewPasswordConfirm] = useState('');
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [savingPassword, setSavingPassword] = useState(false);

  const isAdmin = user.role === 'admin';
  const initial = (user.name || 'U').trim().charAt(0).toUpperCase();

  useEffect(() => {
    if (user.email) return;
    void apiRequest<{ user: AuthUser }>('me')
      .then((res) => {
        if (res.data?.user) {
          onUserUpdated(res.data.user);
        }
      })
      .catch(() => {});
  }, [onUserUpdated, user.email]);

  async function handleProfileSubmit(e: FormEvent) {
    e.preventDefault();
    const trimmed = name.trim();
    if (trimmed.length < 3) {
      showToast('Nama minimal 3 karakter.', 'error');
      return;
    }

    setSavingProfile(true);
    try {
      const res = await apiRequest<{ user: AuthUser }>('profile', {
        method: 'POST',
        body: { name: trimmed },
      });
      if (res.data?.user) {
        onUserUpdated(res.data.user);
        setName(res.data.user.name);
      }
      showToast(res.message || 'Profil berhasil diperbarui.', 'success');
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal memperbarui profil.', 'error');
    } finally {
      setSavingProfile(false);
    }
  }

  async function handlePasswordSubmit(e: FormEvent) {
    e.preventDefault();
    if (!currentPassword || newPassword.length < 8) {
      showToast('Password baru minimal 8 karakter.', 'error');
      return;
    }
    if (newPassword !== newPasswordConfirm) {
      showToast('Konfirmasi password baru tidak sama.', 'error');
      return;
    }

    setSavingPassword(true);
    try {
      const res = await apiRequest('profile/password', {
        method: 'POST',
        body: {
          current_password: currentPassword,
          new_password: newPassword,
          new_password_confirm: newPasswordConfirm,
        },
      });
      setCurrentPassword('');
      setNewPassword('');
      setNewPasswordConfirm('');
      showToast(res.message || 'Password berhasil diperbarui.', 'success');
    } catch (err) {
      showToast(err instanceof ApiError ? err.message : 'Gagal mengganti password.', 'error');
    } finally {
      setSavingPassword(false);
    }
  }

  return (
    <div className="crud-page">
      <div className="wms-page-head">
        <div>
          <h2 className="page-heading">Profil Saya</h2>
          <p className="page-sub">Kelola identitas akun dan kata sandi pribadi Anda</p>
        </div>
      </div>

      <div className="wms-profile-grid">
        <section className="panel wms-profile-col">
          <div className="panel-head">
            <div>
              <h3 className="panel-title">Informasi Akun</h3>
              <p className="panel-sub">Nama tampilan yang tercatat pada setiap transaksi stok</p>
            </div>
            <span className={`pill ${isAdmin ? 'pill-in' : ''}`}>
              <ShieldCheck size={13} strokeWidth={1.75} />
              <span>{isAdmin ? 'Admin' : 'Staff Gudang'}</span>
            </span>
          </div>

          <div className="p-4 pt-3">
            <div className="d-flex align-items-center gap-3 mb-4">
              <span className={`topbar-user-avatar ${isAdmin ? 'avatar-admin' : 'avatar-staff'}`}>
                {initial}
              </span>
              <div>
                <div className="fw-semibold">{user.name}</div>
                <div className="text-muted small">{user.email || '-'}</div>
              </div>
            </div>

            <form onSubmit={handleProfileSubmit} className="d-flex flex-column gap-3">
              <div>
                <label className="form-label" htmlFor="profileName">
                  Nama Lengkap
                </label>
                <input
                  id="profileName"
                  type="text"
                  className="form-control"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  required
                  minLength={3}
                  maxLength={100}
                />
              </div>

              <div>
                <label className="form-label" htmlFor="profileEmail">
                  Email Login
                </label>
                <input
                  id="profileEmail"
                  type="email"
                  className="form-control"
                  value={user.email || ''}
                  disabled
                  readOnly
                />
                <div className="form-text">
                  Email digunakan untuk login dan hanya dapat dikelola oleh Admin.
                </div>
              </div>

              <div className="pt-1">
                <button type="submit" className="btn btn-primary-ui" disabled={savingProfile}>
                  <UserCheck size={15} strokeWidth={1.75} />
                  <span>{savingProfile ? 'Menyimpan…' : 'Simpan Nama'}</span>
                </button>
              </div>
            </form>
          </div>
        </section>

        <section className="panel wms-profile-col">
          <div className="panel-head">
            <div>
              <h3 className="panel-title">Ganti Password</h3>
              <p className="panel-sub">Gunakan password minimal 8 karakter yang kuat</p>
            </div>
          </div>

          <div className="p-4 pt-3">
            <form onSubmit={handlePasswordSubmit} className="d-flex flex-column gap-3">
              <div>
                <label className="form-label" htmlFor="currentPassword">
                  Password Saat Ini
                </label>
                <div className="input-group">
                  <input
                    id="currentPassword"
                    type={showCurrent ? 'text' : 'password'}
                    className="form-control"
                    value={currentPassword}
                    onChange={(e) => setCurrentPassword(e.target.value)}
                    required
                    autoComplete="current-password"
                  />
                  <button
                    type="button"
                    className="btn btn-outline-secondary"
                    aria-label={showCurrent ? 'Sembunyikan password' : 'Lihat password'}
                    onClick={() => setShowCurrent((v) => !v)}
                  >
                    {showCurrent ? <EyeOff size={15} /> : <Eye size={15} />}
                  </button>
                </div>
              </div>

              <div>
                <label className="form-label" htmlFor="newPassword">
                  Password Baru
                </label>
                <div className="input-group">
                  <input
                    id="newPassword"
                    type={showNew ? 'text' : 'password'}
                    className="form-control"
                    value={newPassword}
                    onChange={(e) => setNewPassword(e.target.value)}
                    required
                    minLength={8}
                    maxLength={72}
                    autoComplete="new-password"
                  />
                  <button
                    type="button"
                    className="btn btn-outline-secondary"
                    aria-label={showNew ? 'Sembunyikan password' : 'Lihat password'}
                    onClick={() => setShowNew((v) => !v)}
                  >
                    {showNew ? <EyeOff size={15} /> : <Eye size={15} />}
                  </button>
                </div>
              </div>

              <div>
                <label className="form-label" htmlFor="newPasswordConfirm">
                  Konfirmasi Password Baru
                </label>
                <div className="input-group">
                  <input
                    id="newPasswordConfirm"
                    type={showConfirm ? 'text' : 'password'}
                    className="form-control"
                    value={newPasswordConfirm}
                    onChange={(e) => setNewPasswordConfirm(e.target.value)}
                    required
                    minLength={8}
                    maxLength={72}
                    autoComplete="new-password"
                  />
                  <button
                    type="button"
                    className="btn btn-outline-secondary"
                    aria-label={showConfirm ? 'Sembunyikan password' : 'Lihat password'}
                    onClick={() => setShowConfirm((v) => !v)}
                  >
                    {showConfirm ? <EyeOff size={15} /> : <Eye size={15} />}
                  </button>
                </div>
              </div>

              <div className="pt-1">
                <button type="submit" className="btn btn-primary-ui" disabled={savingPassword}>
                  <KeyRound size={15} strokeWidth={1.75} />
                  <span>{savingPassword ? 'Memproses…' : 'Perbarui Password'}</span>
                </button>
              </div>
            </form>
          </div>
        </section>
      </div>
    </div>
  );
}
