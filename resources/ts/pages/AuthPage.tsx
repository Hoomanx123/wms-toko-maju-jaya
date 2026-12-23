import { useEffect, useRef, useState, type FormEvent, type MouseEvent } from 'react';
import {
  ArrowLeftRight,
  BellRing,
  Eye,
  EyeOff,
  Lock,
  LockKeyhole,
  Mail,
  Moon,
  ShieldCheck,
  Sun,
  UserRound,
} from 'lucide-react';
import { ApiError, apiRequest, appUrl, showToast } from '../lib/api';
import { useTheme } from '../lib/theme';
import type { FlashData } from '../types';

interface AuthPageProps {
  mode: 'login' | 'register';
  flash?: FlashData;
  registrationOpen?: boolean;
  onSwitchMode: (mode: 'login' | 'register') => void;
}

export function AuthPage({
  mode,
  flash,
  registrationOpen = true,
  onSwitchMode,
}: AuthPageProps) {
  const isRegister = mode === 'register';
  const { theme, toggleTheme } = useTheme();
  const isDark = theme === 'dark';

  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirm, setPasswordConfirm] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showPasswordConfirm, setShowPasswordConfirm] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [showFlash, setShowFlash] = useState(true);
  const prevModeRef = useRef(mode);

  useEffect(() => {
    if (prevModeRef.current === mode) return;
    prevModeRef.current = mode;
    setPassword('');
    setPasswordConfirm('');
    setShowPassword(false);
    setShowPasswordConfirm(false);
    setErrorMessage(null);
    setShowFlash(false);
  }, [mode]);

  const handleModeLink = (event: MouseEvent<HTMLAnchorElement>, next: 'login' | 'register') => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
      return;
    }
    event.preventDefault();
    onSwitchMode(next);
  };

  const passwordsMatch =
    passwordConfirm.length > 0 && password.length > 0 && password === passwordConfirm;
  const passwordsMismatch =
    passwordConfirm.length > 0 && password !== passwordConfirm;

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setShowFlash(false);
    if (isRegister && password !== passwordConfirm) {
      setErrorMessage('Konfirmasi password belum cocok dengan password.');
      return;
    }
    setErrorMessage(null);
    setSubmitting(true);

    try {
      if (isRegister) {
        const res = await apiRequest('register', {
          method: 'POST',
          body: { name, email, password, password_confirm: passwordConfirm },
          skipAuthRedirect: true,
        });
        showToast(res.message || 'Pendaftaran berhasil. Silakan login.', 'success');
        setPassword('');
        setPasswordConfirm('');
        onSwitchMode('login');
      } else {
        await apiRequest('login', {
          method: 'POST',
          body: { email, password },
          skipAuthRedirect: true,
        });
        window.location.assign(appUrl('dashboard'));
      }
    } catch (error) {
      if (error instanceof ApiError) {
        setErrorMessage(error.message);
      } else {
        setErrorMessage('Tidak dapat menghubungi server. Silakan coba lagi.');
      }
    } finally {
      setSubmitting(false);
    }
  };

  const flashErrorText =
    flash?.error || (flash?.errors && flash.errors.length ? flash.errors.join(' ') : null);

  return (
    <div className="auth-shell">
      <aside className="auth-panel">
        <div className="auth-brand brand-lockup-light brand-lockup-lg">
          <img
            src={appUrl('brand/logo-mark-light.svg')}
            alt=""
            className="brand-mark-img"
          />
          <span className="brand-wordmark">
            <span className="brand-wordmark-title">MAJU JAYA</span>
            <span className="brand-wordmark-sub">WAREHOUSE MANAGEMENT SYSTEM</span>
          </span>
        </div>

        <div>
          <svg
            className="scene"
            viewBox="0 0 440 290"
            fill="none"
            role="img"
            aria-label="Ilustrasi rak gudang dengan satu slot kosong"
          >
            <defs>
              <linearGradient id="scene-blue" x1="0" y1="0" x2="0.35" y2="1">
                <stop offset="0" stopColor="#7DB4FF" />
                <stop offset="0.5" stopColor="#2F6BEA" />
                <stop offset="1" stopColor="#1A47C0" />
              </linearGradient>
              <linearGradient id="scene-steel" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stopColor="#CBD5E1" stopOpacity="0.16" />
                <stop offset="1" stopColor="#64748B" stopOpacity="0.05" />
              </linearGradient>
            </defs>
            <rect x="40" y="36" width="6" height="226" rx="2" fill="rgba(255,255,255,.22)" />
            <rect x="394" y="36" width="6" height="226" rx="2" fill="rgba(255,255,255,.22)" />
            <rect x="40" y="96" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)" />
            <rect x="40" y="176" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)" />
            <rect x="40" y="256" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)" />
            <rect x="24" y="262" width="392" height="3" rx="1.5" fill="rgba(255,255,255,.14)" />
            <g className="bx">
              <rect x="60" y="202" width="66" height="54" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="90" y="202" width="6" height="23" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="134" y="218" width="48" height="38" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="155" y="218" width="6" height="16" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="190" y="194" width="78" height="62" rx="3" fill="url(#scene-blue)" stroke="rgba(147,197,253,.9)" strokeWidth="1" />
              <rect x="226" y="194" width="6" height="26" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="276" y="222" width="42" height="34" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="294" y="222" width="6" height="14" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="326" y="206" width="40" height="50" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="343" y="206" width="6" height="21" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="58" y="130" width="54" height="46" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="82" y="130" width="6" height="19" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="120" y="138" width="74" height="38" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="154" y="138" width="6" height="16" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="202" y="120" width="46" height="56" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="222" y="120" width="6" height="24" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="256" y="134" width="68" height="42" rx="3" fill="url(#scene-blue)" stroke="rgba(147,197,253,.9)" strokeWidth="1" />
              <rect x="287" y="134" width="6" height="18" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="334" y="142" width="34" height="34" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="348" y="142" width="6" height="14" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="62" y="54" width="58" height="42" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="88" y="54" width="6" height="18" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="128" y="64" width="40" height="32" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="145" y="64" width="6" height="13" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="176" y="48" width="84" height="48" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="215" y="48" width="6" height="20" fill="rgba(255,255,255,.16)" />
            </g>
            <g className="bx">
              <rect x="270" y="60" width="48" height="36" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" strokeWidth="1" />
              <rect x="291" y="60" width="6" height="15" fill="rgba(255,255,255,.16)" />
            </g>
            <rect
              className="slot"
              x="330"
              y="56"
              width="58"
              height="40"
              rx="3"
              stroke="#F5A800"
              strokeWidth="1.5"
              strokeDasharray="5 5"
              fill="rgba(245,168,0,.08)"
            />
          </svg>

          <h2 className="auth-headline">Stok gudang yang selalu tercatat rapi.</h2>
          <p className="auth-lead">
            Catat barang masuk dan keluar, lalu terima peringatan sebelum persediaan habis.
          </p>
        </div>

        <ul className="auth-points">
          <li>
            <BellRing size={16} strokeWidth={1.5} /> Peringatan stok menipis
          </li>
          <li>
            <ArrowLeftRight size={16} strokeWidth={1.5} /> Barang masuk dan keluar terintegrasi
          </li>
          <li>
            <ShieldCheck size={16} strokeWidth={1.5} /> Hak akses Admin dan Staff Gudang
          </li>
        </ul>
      </aside>

      <main className="auth-main">
        <button
          type="button"
          className="theme-toggle-btn auth-theme-toggle"
          aria-label={isDark ? 'Aktifkan mode terang' : 'Aktifkan mode malam'}
          aria-pressed={isDark}
          title={isDark ? 'Mode terang' : 'Mode malam'}
          onClick={toggleTheme}
        >
          {isDark ? <Sun size={16} strokeWidth={1.75} /> : <Moon size={16} strokeWidth={1.75} />}
        </button>

        <svg
          className="auth-silhouette"
          viewBox="0 0 1440 400"
          preserveAspectRatio="xMidYMax slice"
          aria-hidden="true"
          focusable="false"
        >
          <defs>
            <mask id="sil-cut">
              <rect width="1440" height="400" fill="#fff" />
              <rect x="100" y="312" width="72" height="88" fill="#000" />
              <rect x="230" y="312" width="72" height="88" fill="#000" />
              <rect x="360" y="312" width="72" height="88" fill="#000" />
              <rect x="490" y="312" width="72" height="88" fill="#000" />
              <rect x="84" y="266" width="34" height="14" fill="#000" />
              <rect x="142" y="266" width="34" height="14" fill="#000" />
              <rect x="200" y="266" width="34" height="14" fill="#000" />
              <rect x="258" y="266" width="34" height="14" fill="#000" />
              <rect x="316" y="266" width="34" height="14" fill="#000" />
              <rect x="374" y="266" width="34" height="14" fill="#000" />
              <rect x="432" y="266" width="34" height="14" fill="#000" />
              <rect x="490" y="266" width="34" height="14" fill="#000" />
              <rect x="548" y="266" width="34" height="14" fill="#000" />
              <rect x="932" y="332" width="54" height="68" fill="#000" />
              <rect x="1010" y="332" width="54" height="68" fill="#000" />
              <rect x="1088" y="332" width="54" height="68" fill="#000" />
              <rect x="1166" y="332" width="54" height="68" fill="#000" />
              <rect x="1244" y="332" width="54" height="68" fill="#000" />
              <rect x="1322" y="332" width="54" height="68" fill="#000" />
              <rect x="940" y="252" width="410" height="20" fill="#000" />
            </mask>
          </defs>
          <g fill="currentColor">
            <g mask="url(#sil-cut)">
              <path d="M60 250 L60 200 L172 250 L172 200 L284 250 L284 200 L396 250 L396 200 L508 250 L508 200 L620 250 L620 400 L60 400 Z" />
              <rect x="900" y="232" width="500" height="168" />
              <rect x="890" y="222" width="520" height="12" />
              <rect x="880" y="318" width="540" height="8" />
              <rect x="930" y="200" width="44" height="22" />
              <rect x="1110" y="194" width="58" height="28" />
              <rect x="1260" y="204" width="36" height="18" />
            </g>
            <rect x="540" y="150" width="16" height="100" />
            <rect x="535" y="144" width="26" height="8" />
            <path d="M1412 400 V240 a22 22 0 0 1 44 0 V400 Z" />
            <rect x="650" y="236" width="6" height="164" />
            <rect x="706" y="236" width="6" height="164" />
            <rect x="762" y="236" width="6" height="164" />
            <rect x="650" y="284" width="118" height="6" />
            <rect x="650" y="334" width="118" height="6" />
            <rect x="650" y="384" width="118" height="6" />
            <rect x="660" y="252" width="34" height="32" />
            <rect x="700" y="264" width="28" height="20" />
            <rect x="712" y="300" width="40" height="34" />
            <rect x="660" y="306" width="40" height="28" />
            <rect x="666" y="352" width="30" height="32" />
            <rect x="716" y="356" width="42" height="28" />
            <rect x="734" y="258" width="26" height="26" />
            <circle cx="808" cy="391" r="9" />
            <circle cx="846" cy="391" r="9" />
            <rect x="796" y="364" width="62" height="22" rx="3" />
            <rect x="800" y="336" width="4" height="30" />
            <rect x="838" y="336" width="4" height="30" />
            <rect x="798" y="332" width="48" height="6" />
            <rect x="862" y="318" width="5" height="82" />
            <rect x="867" y="394" width="26" height="4" />
            <rect x="858" y="372" width="9" height="6" />
            <rect x="14" y="364" width="46" height="36" />
            <rect x="24" y="332" width="30" height="32" />
            <rect x="0" y="388" width="70" height="12" />
          </g>
        </svg>

        <div className="auth-wrap">
          <div className={`auth-brand-mobile ${isDark ? 'brand-lockup-light' : 'brand-lockup-dark'}`}>
            <img
              src={appUrl(isDark ? 'brand/logo-mark-light.svg' : 'brand/logo-mark-dark.svg')}
              alt=""
              className="brand-mark-img"
            />
            <span className="brand-wordmark">
              <span className="brand-wordmark-title">MAJU JAYA</span>
              <span className="brand-wordmark-sub">WAREHOUSE MANAGEMENT SYSTEM</span>
            </span>
          </div>

          <div className="auth-card" key={mode}>
            <span className="auth-badge">{isRegister ? 'Pendaftaran Akun' : 'Portal Gudang'}</span>
            <h1 className="auth-title">{isRegister ? 'Register Akun Baru' : 'Login Toko Maju Jaya'}</h1>
            <p className="auth-sub">Sistem Informasi Manajemen Gudang</p>

            {isRegister && !registrationOpen ? (
              <div>
                <div className="alert alert-danger" role="alert">
                  Pendaftaran akun sedang ditutup. Hubungi Admin untuk membuat akun baru.
                </div>
                <a
                  href={appUrl('login')}
                  className="btn-auth text-decoration-none"
                  onClick={(e) => handleModeLink(e, 'login')}
                >
                  Kembali ke Login
                </a>
              </div>
            ) : (
            <form onSubmit={handleSubmit}>
              {isRegister ? (
                <div className="f-group">
                  <label htmlFor="name" className="f-label">
                    Nama Lengkap
                  </label>
                  <div className="f-field">
                    <UserRound size={16} className="f-ico" />
                    <input
                      type="text"
                      id="name"
                      name="name"
                      className="f-input"
                      autoComplete="name"
                      placeholder="Nama lengkap"
                      minLength={3}
                      maxLength={100}
                      value={name}
                      onChange={(e) => setName(e.target.value)}
                      required
                    />
                  </div>
                </div>
              ) : null}

              <div className="f-group">
                <label htmlFor="email" className="f-label">
                  Email
                </label>
                <div className="f-field">
                  <Mail size={16} className="f-ico" />
                  <input
                    type="email"
                    id="email"
                    name="email"
                    className="f-input"
                    autoComplete="email"
                    placeholder="nama@email.com"
                    maxLength={100}
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    required
                  />
                </div>
              </div>

              <div className="f-group">
                <label htmlFor="password" className="f-label">
                  Password
                </label>
                <div className="f-field">
                  <Lock size={16} className="f-ico" />
                  <input
                    type={showPassword ? 'text' : 'password'}
                    id="password"
                    name="password"
                    className="f-input has-toggle"
                    autoComplete={isRegister ? 'new-password' : 'current-password'}
                    placeholder={isRegister ? 'Minimal 8 karakter' : 'Masukkan password'}
                    minLength={isRegister ? 8 : undefined}
                    maxLength={72}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    required
                  />
                  <button
                    type="button"
                    className="f-toggle"
                    aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                    aria-pressed={showPassword}
                    onClick={() => setShowPassword((prev) => !prev)}
                  >
                    {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                  </button>
                </div>
                {isRegister ? (
                  <div className={`wms-hint ${password.length >= 8 ? 'is-ok' : ''}`}>
                    {password.length === 0
                      ? 'Gunakan minimal 8 karakter.'
                      : password.length >= 8
                        ? 'Panjang password memenuhi syarat.'
                        : `Minimal 8 karakter (${password.length}/8).`}
                  </div>
                ) : null}
              </div>

              {isRegister ? (
                <div className="f-group">
                  <label htmlFor="password_confirm" className="f-label">
                    Konfirmasi Password
                  </label>
                  <div className="f-field">
                    <LockKeyhole size={16} className="f-ico" />
                    <input
                      type={showPasswordConfirm ? 'text' : 'password'}
                      id="password_confirm"
                      name="password_confirm"
                      className="f-input has-toggle"
                      autoComplete="new-password"
                      placeholder="Ulangi password"
                      minLength={8}
                      maxLength={72}
                      value={passwordConfirm}
                      onChange={(e) => setPasswordConfirm(e.target.value)}
                      required
                    />
                    <button
                      type="button"
                      className="f-toggle"
                      aria-label={showPasswordConfirm ? 'Sembunyikan password' : 'Tampilkan password'}
                      aria-pressed={showPasswordConfirm}
                      onClick={() => setShowPasswordConfirm((prev) => !prev)}
                    >
                      {showPasswordConfirm ? <EyeOff size={16} /> : <Eye size={16} />}
                    </button>
                  </div>
                  {passwordsMatch ? (
                    <div className="wms-hint is-ok">Password cocok.</div>
                  ) : passwordsMismatch ? (
                    <div className="wms-hint is-err">Konfirmasi password belum cocok.</div>
                  ) : null}
                </div>
              ) : null}

              {errorMessage ? (
                <div className="alert alert-danger" role="alert" aria-live="polite">
                  {errorMessage}
                </div>
              ) : showFlash && flashErrorText ? (
                <div className="alert alert-danger" role="alert">
                  {flashErrorText}
                </div>
              ) : showFlash && flash?.success ? (
                <div className="alert alert-success" role="alert">
                  {flash.success}
                </div>
              ) : null}

              <button type="submit" className="btn-auth" disabled={submitting}>
                {submitting
                  ? isRegister
                    ? 'Mendaftar…'
                    : 'Masuk…'
                  : isRegister
                    ? 'Register'
                    : 'Login'}
              </button>

              {isRegister || registrationOpen ? (
                <p className="auth-switch">
                  {isRegister ? 'Sudah punya akun? ' : 'Belum punya akun? '}
                  <a
                    href={appUrl(isRegister ? 'login' : 'register')}
                    onClick={(e) => handleModeLink(e, isRegister ? 'login' : 'register')}
                  >
                    {isRegister ? 'Login' : 'Register'}
                  </a>
                </p>
              ) : null}
            </form>
            )}
          </div>
        </div>
      </main>
    </div>
  );
}
