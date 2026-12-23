import { useCallback, useEffect, useState } from 'react';

export type ThemeMode = 'light' | 'dark';

export const THEME_STORAGE_KEY = 'mj_theme';
const THEME_EVENT = 'mj-theme-change';

export function readStoredTheme(): ThemeMode {
  try {
    const saved = window.localStorage.getItem(THEME_STORAGE_KEY);
    if (saved === 'dark' || saved === 'light') {
      return saved;
    }
  } catch {
    // Abaikan jika storage diblokir browser (mis. mode privat ketat)
  }

  return 'light';
}

export function applyTheme(mode: ThemeMode): void {
  const root = document.documentElement;
  root.dataset.theme = mode;
  root.dataset.bsTheme = mode;
}

export function persistTheme(mode: ThemeMode): void {
  applyTheme(mode);
  try {
    window.localStorage.setItem(THEME_STORAGE_KEY, mode);
  } catch {
    // Abaikan jika storage diblokir
  }
  window.dispatchEvent(new CustomEvent<ThemeMode>(THEME_EVENT, { detail: mode }));
}

export function initTheme(): ThemeMode {
  const mode = readStoredTheme();
  applyTheme(mode);
  return mode;
}

export function useTheme(): { theme: ThemeMode; setTheme: (mode: ThemeMode) => void; toggleTheme: () => void } {
  const [theme, setThemeState] = useState<ThemeMode>(() => {
    const current = document.documentElement.dataset.theme;
    return current === 'dark' || current === 'light' ? current : readStoredTheme();
  });

  useEffect(() => {
    const onThemeChange = (event: Event) => {
      const next = (event as CustomEvent<ThemeMode>).detail;
      if (next === 'dark' || next === 'light') {
        setThemeState(next);
      }
    };
    const onStorage = (event: StorageEvent) => {
      if (event.key === THEME_STORAGE_KEY && (event.newValue === 'dark' || event.newValue === 'light')) {
        applyTheme(event.newValue);
        setThemeState(event.newValue);
      }
    };

    window.addEventListener(THEME_EVENT, onThemeChange);
    window.addEventListener('storage', onStorage);
    return () => {
      window.removeEventListener(THEME_EVENT, onThemeChange);
      window.removeEventListener('storage', onStorage);
    };
  }, []);

  const setTheme = useCallback((mode: ThemeMode) => {
    persistTheme(mode);
    setThemeState(mode);
  }, []);

  const toggleTheme = useCallback(() => {
    const next: ThemeMode = theme === 'dark' ? 'light' : 'dark';
    persistTheme(next);
    setThemeState(next);
  }, [theme]);

  return { theme, setTheme, toggleTheme };
}
