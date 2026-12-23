<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Satu sumber kebenaran untuk validasi dan klasifikasi status kadaluarsa barang.
 * Menggunakan timezone Asia/Jakarta agar konsisten dengan konfigurasi aplikasi.
 */
final class ExpiryHelper
{
    public const TIMEZONE  = 'Asia/Jakarta';
    public const SOON_DAYS = 30;

    public const VALID_FILTERS = ['expired', 'expiring_soon', 'attention', 'safe', 'none'];

    public static function today(?DateTimeImmutable $now = null): DateTimeImmutable
    {
        $tz = new DateTimeZone(self::TIMEZONE);
        $dt = $now !== null ? $now->setTimezone($tz) : new DateTimeImmutable('now', $tz);

        return $dt->setTime(0, 0, 0);
    }

    public static function isValidDate(string $value): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) !== 1) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    /**
     * Normalisasi string kosong menjadi null. Nilai non-kosong dibiarkan agar validator dapat menolaknya.
     */
    public static function normalize(mixed $value): ?string
    {
        if ($value === null || ! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array{expiry_status:'none'|'expired'|'expiring_soon'|'safe',days_until_expiry:int|null}
     */
    public static function evaluate(?string $expiredAt, ?DateTimeImmutable $today = null): array
    {
        $normalized = self::normalize($expiredAt);
        if ($normalized === null || ! self::isValidDate($normalized)) {
            return [
                'expiry_status'     => 'none',
                'days_until_expiry' => null,
            ];
        }

        $tz      = new DateTimeZone(self::TIMEZONE);
        $refDate = $today !== null ? $today->setTimezone($tz)->setTime(0, 0, 0) : self::today();
        $expDate = DateTimeImmutable::createFromFormat('!Y-m-d', $normalized, $tz);

        if ($expDate === false) {
            return [
                'expiry_status'     => 'none',
                'days_until_expiry' => null,
            ];
        }

        $days = (int) $refDate->diff($expDate)->format('%r%a');

        if ($days <= 0) {
            return [
                'expiry_status'     => 'expired',
                'days_until_expiry' => $days,
            ];
        }

        if ($days <= self::SOON_DAYS) {
            return [
                'expiry_status'     => 'expiring_soon',
                'days_until_expiry' => $days,
            ];
        }

        return [
            'expiry_status'     => 'safe',
            'days_until_expiry' => $days,
        ];
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'expired'       => 'Kadaluarsa',
            'expiring_soon' => 'Segera kadaluarsa',
            'safe'          => 'Aman',
            default         => 'Tidak ada',
        };
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public static function decorateRow(array $row, ?DateTimeImmutable $today = null): array
    {
        $expiredAt = isset($row['expired_at']) && $row['expired_at'] !== ''
            ? (string) $row['expired_at']
            : null;
        $meta = self::evaluate($expiredAt, $today);

        $row['expired_at']        = $expiredAt;
        $row['expiry_status']     = $meta['expiry_status'];
        $row['days_until_expiry'] = $meta['days_until_expiry'];

        return $row;
    }

    /**
     * @param list<array<string,mixed>> $rows
     * @return list<array<string,mixed>>
     */
    public static function decorateRows(array $rows, ?DateTimeImmutable $today = null): array
    {
        $ref = $today ?? self::today();

        return array_map(
            static fn (array $row): array => self::decorateRow($row, $ref),
            $rows
        );
    }
}
