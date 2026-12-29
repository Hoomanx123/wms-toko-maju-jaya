import { Notyf } from 'notyf';
import type { ApiResponse, BootstrapData, PageKey } from '../types';

let cachedBootstrap: BootstrapData | null = null;

export function getBootstrap(): BootstrapData {
  if (cachedBootstrap) {
    return cachedBootstrap;
  }

  const el = document.getElementById('app-bootstrap');
  if (el?.textContent) {
    try {
      cachedBootstrap = JSON.parse(el.textContent) as BootstrapData;
      return cachedBootstrap;
    } catch {
      // Fallback below
    }
  }

  const metaBase = document.querySelector<HTMLMetaElement>('meta[name="app-base-url"]')?.content || '/';
  const page = (document.getElementById('app')?.dataset.uiPage as PageKey | undefined) || 'login';

  cachedBootstrap = {
    baseUrl: metaBase,
    page,
    title: document.title.replace(/\s*(?:—\s*Maju Jaya WMS|\|\s*Toko Maju Jaya)\s*$/, '') || 'WMS',
    active: page,
    user: null,
    flash: {},
    dashboard: null,
  };
  return cachedBootstrap;
}

export function appUrl(path: string, baseUrl = getBootstrap().baseUrl): string {
  return new URL(path.replace(/^\//, ''), baseUrl).toString();
}

export function buildQuery(values: Record<string, string | number | null | undefined>): string {
  const params = new URLSearchParams();
  Object.entries(values).forEach(([key, value]) => {
    if (value !== '' && value !== null && value !== undefined) {
      params.set(key, String(value));
    }
  });
  return params.toString();
}

export function formatMoney(value: number | string | null | undefined): string {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
}

export function formatNumber(value: number | string | null | undefined): string {
  return Number(value || 0).toLocaleString('id-ID');
}

export function todayIso(): string {
  const date = new Date();
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

export function formatDateId(iso: string): string {
  const [y, m, d] = String(iso).split('-');
  const monthLabel = MONTHS[Number(m) - 1];
  return m && monthLabel ? `${d} ${monthLabel} ${y}` : iso;
}

const notyfInstance = new Notyf({
  duration: 4500,
  ripple: true,
  dismissible: true,
  position: { x: 'right', y: 'top' },
  types: [
    { type: 'success', background: '#047857' },
    { type: 'error', background: '#DC2626' },
  ],
});

function escapeHtml(text: string): string {
  return text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function showToast(message: string, type: 'success' | 'error' = 'success'): void {
  if (!message) return;
  const safeMessage = escapeHtml(message);
  if (type === 'error') {
    notyfInstance.error(safeMessage);
  } else {
    notyfInstance.success(safeMessage);
  }
}

interface CsrfPayload {
  token: string;
  header: string;
  field: string;
}

let cachedCsrf: CsrfPayload | null = null;
let csrfInflight: Promise<CsrfPayload> | null = null;

async function resolveCsrf(forceRefresh = false): Promise<CsrfPayload> {
  if (!forceRefresh && cachedCsrf) {
    return cachedCsrf;
  }
  if (!forceRefresh && csrfInflight) {
    return csrfInflight;
  }

  csrfInflight = (async () => {
    const csrfResponse = await fetch(appUrl('csrf'), {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json' },
    });
    const csrfPayload = (await csrfResponse.json()) as ApiResponse<CsrfPayload>;
    if (!csrfResponse.ok || csrfPayload.status !== 'success') {
      throw new ApiError(
        'Token keamanan tidak dapat diperoleh. Muat ulang halaman dan coba lagi.',
        csrfResponse.status,
      );
    }
    cachedCsrf = csrfPayload.data;
    return cachedCsrf;
  })();

  try {
    return await csrfInflight;
  } finally {
    csrfInflight = null;
  }
}

export class ApiError extends Error {
  status: number;
  errors?: Record<string, string>;

  constructor(message: string, status: number, errors?: Record<string, string>) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export async function apiRequest<T>(
  path: string,
  options: {
    method?: string;
    body?: Record<string, unknown> | FormData;
    headers?: HeadersInit;
    skipAuthRedirect?: boolean;
  } = {},
): Promise<ApiResponse<T>> {
  const method = (options.method || 'GET').toUpperCase();
  const isMutation = method !== 'GET' && method !== 'HEAD';

  let body: BodyInit | undefined;
  if (options.body instanceof FormData) {
    body = options.body;
  } else if (options.body && typeof options.body === 'object') {
    body = JSON.stringify(options.body);
  }

  const sendOnce = async (forceRefreshCsrf: boolean): Promise<Response> => {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    if (body !== undefined && !(body instanceof FormData)) {
      headers.set('Content-Type', 'application/json');
    }
    if (isMutation) {
      const csrf = await resolveCsrf(forceRefreshCsrf);
      headers.set(csrf.header, csrf.token);
    }

    return fetch(appUrl(path), {
      method,
      headers,
      body,
      credentials: 'same-origin',
    });
  };

  let response = await sendOnce(false);
  if (isMutation && response.status === 403) {
    cachedCsrf = null;
    response = await sendOnce(true);
  }

  if (path === 'login' || path === 'register' || path === 'logout') {
    cachedCsrf = null;
  }

  if (response.status === 401 && !options.skipAuthRedirect) {
    window.location.assign(appUrl('login'));
    throw new ApiError('Sesi berakhir. Silakan login kembali.', 401);
  }

  const payload = (await response.json()) as ApiResponse<T>;

  if (!response.ok || payload.status !== 'success') {
    const details =
      payload.errors && typeof payload.errors === 'object'
        ? Object.values(payload.errors).filter(Boolean).join(' ')
        : '';
    throw new ApiError(
      details || payload.message || `Permintaan gagal (${response.status}).`,
      response.status,
      payload.errors,
    );
  }

  return payload;
}

/**
 * Unduh file CSV melalui fetch agar error JSON (403/422/429) ditampilkan
 * sebagai pesan error UI alih-alih mengunduh file .csv berisi JSON.
 */
export async function downloadCsv(path: string, fallbackFilename: string): Promise<void> {
  const response = await fetch(appUrl(path), {
    method: 'GET',
    credentials: 'same-origin',
    headers: { Accept: 'text/csv, application/json' },
  });

  if (response.status === 401) {
    window.location.assign(appUrl('login'));
    throw new ApiError('Sesi berakhir. Silakan login kembali.', 401);
  }

  const contentType = (response.headers.get('Content-Type') || '').toLowerCase();
  if (!response.ok || !contentType.includes('text/csv')) {
    let message = `Gagal mengekspor CSV (${response.status}).`;
    let errors: Record<string, string> | undefined;
    try {
      const payload = (await response.json()) as Partial<ApiResponse<unknown>>;
      errors = payload.errors;
      const details =
        errors && typeof errors === 'object'
          ? Object.values(errors).filter(Boolean).join(' ')
          : '';
      message = details || payload.message || message;
    } catch {
      // Gunakan pesan fallback jika respons bukan JSON valid
    }
    throw new ApiError(message, response.status, errors);
  }

  const disposition = response.headers.get('Content-Disposition') || '';
  const nameMatch = disposition.match(/filename="?([^";]+)"?/i);
  const rawName = (nameMatch?.[1] || fallbackFilename).trim();
  const safeName = rawName.replace(/[\\/]/g, '_') || fallbackFilename;

  const blob = await response.blob();
  const url = window.URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = safeName;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.setTimeout(() => window.URL.revokeObjectURL(url), 1000);
}
