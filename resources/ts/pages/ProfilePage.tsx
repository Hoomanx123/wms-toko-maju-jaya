import { useEffect, useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import { Camera, Eye, EyeOff, KeyRound, ShieldCheck, Trash2, UserCheck, X } from 'lucide-react';
import { ApiError, apiRequest, showToast } from '../lib/api';
import type { AuthUser } from '../types';

const ALLOWED_AVATAR_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_AVATAR_BYTES = 2 * 1024 * 1024;

interface ProfilePageProps {
  user: AuthUser;
  onUserUpdated: (user: AuthUser) => void;
}

export function ProfilePage({ user, onUserUpdated }: ProfilePageProps) {
  const [name, setName] = useState(user.name);
  const [savingProfile, setSavingProfile] = useState(false);

  const fileInputRef = useRef<HTMLInputElement | null>(null);
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [previewDataUrl, setPreviewDataUrl] = useState<string | null>(null);
  const [avatarBroken, setAvatarBroken] = useState(false);
  const [avatarError, setAvatarError] = useState<string | null>(null);
  const [uploadingAvatar, setUploadingAvatar] = useState(false);
  const [deletingAvatar, setDeletingAvatar] = useState(false);

  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [newPasswordConfirm, setNewPasswordConfirm] = useState('');
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [savingPassword, setSavingPassword] = useState(false);

  const isAdmin = user.role === 'admin';
  const initial = (user.name || 'U').trim().charAt(0).toUpperCase();
  const displayAvatarSrc = previewDataUrl || (!avatarBroken && user.avatar_url ? user.avatar_url : null);
  const avatarBusy = uploadingAvatar || deletingAvatar;

  useEffect(() => {
    setAvatarBroken(false);
  }, [user.avatar_url]);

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

  const clearSelectedAvatar = () => {
    setSelectedFile(null);
    setPreviewDataUrl(null);
    setAvatarError(null);
    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
  };

  function handleAvatarPick(e: ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file) return;

    setAvatarError(null);

    if (!ALLOWED_AVATAR_MIMES.includes(file.type)) {
      setAvatarError('Format foto harus JPG, PNG, atau WebP.');
      e.target.value = '';
      return;
    }

    if (file.size > MAX_AVATAR_BYTES) {
      setAvatarError('Ukuran foto profil maksimal 2 MB.');
      e.target.value = '';
      return;
    }

    // CSP memblokir blob:, jadi preview lokal memakai data URL lewat FileReader.
    const reader = new FileReader();
    reader.onload = () => {
      if (typeof reader.result === 'string') {
        setSelectedFile(file);
        setPreviewDataUrl(reader.result);
      } else {
        setAvatarError('Preview gambar gagal dimuat.');
      }
    };
    reader.onerror = () => {
      setAvatarError('File gambar tidak dapat dibaca.');
    };
    reader.readAsDataURL(file);
  }

  async function handleAvatarUpload() {
    if (!selectedFile) return;

    setUploadingAvatar(true);
    setAvatarError(null);
    try {
      const formData = new FormData();
      formData.append('avatar', selectedFile);
      const res = await apiRequest<{ user: AuthUser }>('profile/avatar', {
        method: 'POST',
        body: formData,
      });
      if (res.data?.user) {
        onUserUpdated(res.data.user);
      }
      clearSelectedAvatar();
      setAvatarBroken(false);
      showToast(res.message || 'Foto profil berhasil diperbarui.', 'success');
    } catch (err) {
      const msg = err instanceof ApiError ? err.message : 'Gagal mengunggah foto profil.';
      setAvatarError(msg);
      showToast(msg, 'error');
    } finally {
      setUploadingAvatar(false);
    }
  }

  async function handleAvatarDelete() {
    setDeletingAvatar(true);
    setAvatarError(null);
    try {
      const res = await apiRequest<{ user: AuthUser }>('profile/avatar', {
        method: 'DELETE',
      });
      if (res.data?.user) {
        onUserUpdated(res.data.user);
      }
      clearSelectedAvatar();
      setAvatarBroken(false);
      showToast(res.message || 'Foto profil berhasil dihapus.', 'success');
    } catch (err) {
      const msg = err instanceof ApiError ? err.message : 'Gagal menghapus foto profil.';
      setAvatarError(msg);
      showToast(msg, 'error');
    } finally {
      setDeletingAvatar(false);
    }
  }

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
            <div className="profile-avatar-row mb-4">
              <span
                className={`profile-avatar-lg ${isAdmin ? 'avatar-admin' : 'avatar-staff'} ${
                  displayAvatarSrc ? 'has-image' : ''
                }`}
              >
                {displayAvatarSrc ? (
                  <img
                    src={displayAvatarSrc}
                    alt={`Foto profil ${user.name}`}
                    className="avatar-img"
                    onError={() => {
                      if (previewDataUrl) {
                        clearSelectedAvatar();
                      } else {
                        setAvatarBroken(true);
                      }
                    }}
                  />
                ) : (
                  initial
                )}
              </span>

              <div className="profile-avatar-info">
                <div className="fw-semibold">{user.name}</div>
                <div className="text-muted small mb-2">{user.email || '-'}</div>

                <input
                  ref={fileInputRef}
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  className="d-none"
                  aria-label="Pilih foto profil"
                  onChange={handleAvatarPick}
                />

                <div className="profile-avatar-actions">
                  {previewDataUrl ? (
                    <>
                      <button
                        type="button"
                        className="btn btn-sm btn-primary-ui"
                        disabled={avatarBusy}
                        onClick={handleAvatarUpload}
                      >
                        <Camera size={14} strokeWidth={1.75} />
                        <span>{uploadingAvatar ? 'Mengunggah…' : 'Simpan Foto'}</span>
                      </button>
                      <button
                        type="button"
                        className="btn btn-sm btn-outline-secondary"
                        disabled={avatarBusy}
                        onClick={clearSelectedAvatar}
                      >
                        <X size={14} strokeWidth={1.75} />
                        <span>Batal</span>
                      </button>
                    </>
                  ) : (
                    <>
                      <button
                        type="button"
                        className="btn btn-sm btn-soft"
                        disabled={avatarBusy}
                        onClick={() => fileInputRef.current?.click()}
                      >
                        <Camera size={14} strokeWidth={1.75} />
                        <span>Unggah Foto</span>
                      </button>
                      {user.avatar_url ? (
                        <button
                          type="button"
                          className="btn btn-sm btn-outline-danger"
                          disabled={avatarBusy}
                          onClick={handleAvatarDelete}
                        >
                          <Trash2 size={14} strokeWidth={1.75} />
                          <span>{deletingAvatar ? 'Menghapus…' : 'Hapus Foto'}</span>
                        </button>
                      ) : null}
                    </>
                  )}
                </div>

                <div className="form-text mt-1">
                  Format JPG, PNG, atau WebP (maks. 2 MB).
                </div>
                {avatarError ? (
                  <div className="wms-hint is-err" role="alert">
                    {avatarError}
                  </div>
                ) : null}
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
