/**
 * Helper sapaan, tanggal, dan jam real-time untuk Dashboard (locale id-ID).
 * Menggunakan zona waktu lokal perangkat pengguna agar selalu akurat,
 * selaras dengan `Asia/Jakarta` pada perangkat di Indonesia Barat.
 */

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
});

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
  hour: '2-digit',
  minute: '2-digit',
  hour12: false,
  timeZoneName: 'short',
});

/**
 * Aturan sapaan bahasa Indonesia:
 * - 00:00 – 03:59 : Selamat malam (dini hari)
 * - 04:00 – 10:59 : Selamat pagi
 * - 11:00 – 14:59 : Selamat siang
 * - 15:00 – 17:59 : Selamat sore
 * - 18:00 – 23:59 : Selamat malam
 */
export function getGreetingPart(date: Date): 'pagi' | 'siang' | 'sore' | 'malam' {
  const hour = date.getHours();
  if (hour >= 4 && hour <= 10) return 'pagi';
  if (hour >= 11 && hour <= 14) return 'siang';
  if (hour >= 15 && hour <= 17) return 'sore';
  return 'malam';
}

export function formatLiveGreeting(date: Date, firstName: string): string {
  const part = getGreetingPart(date);
  return firstName ? `Selamat ${part}, ${firstName}` : `Selamat ${part}`;
}

export function formatLiveDate(date: Date): string {
  return dateFormatter.format(date);
}

export function formatLiveTime(date: Date): string {
  // Normalisasi pemisah waktu id-ID (03.15 -> 03:15)
  return timeFormatter.format(date).replace(/^(\d{2})\.(\d{2})/, '$1:$2');
}

export function formatMinuteKey(date: Date): string {
  return `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}-${date.getHours()}-${date.getMinutes()}`;
}
