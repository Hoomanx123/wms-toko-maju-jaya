import type { ExpiryStatus } from '../types';

export function expiryStatusLabel(status?: ExpiryStatus, days?: number | null): string {
  switch (status) {
    case 'expired':
      return days === 0 ? 'Hari ini' : 'Kadaluarsa';
    case 'expiring_soon':
      return typeof days === 'number' && days > 0 ? `${days} hari lagi` : 'Segera';
    case 'safe':
      return 'Aman';
    default:
      return '';
  }
}

export function expiryPillClass(status?: ExpiryStatus): string {
  switch (status) {
    case 'expired':
      return 'pill-low';
    case 'expiring_soon':
      return 'pill-expiring';
    case 'safe':
      return 'pill-in';
    default:
      return 'pill-ok';
  }
}
