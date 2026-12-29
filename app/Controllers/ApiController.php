<?php

namespace App\Controllers;

use App\Models\SecurityAuditLogModel;
use CodeIgniter\HTTP\ResponseInterface;
use JsonException;

abstract class ApiController extends BaseController
{
    public const SESSION_USER_ID = 'user_id';
    public const SESSION_ROLE    = 'role';

    protected function input(): ?array
    {
        if (str_contains(strtolower($this->request->getHeaderLine('Content-Type')), 'application/json')) {
            try {
                $input = json_decode($this->request->getBody(), true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return null;
            }
        } else {
            $input = $this->request->getPost();
        }

        if (! is_array($input)) {
            return null;
        }

        array_walk_recursive($input, static function (&$value): void {
            if (is_string($value)) {
                $value = trim($value);
            }
        });

        return $input;
    }

    protected function success(mixed $data = null, string $message = '', int $code = 200): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
        ]);
    }

    protected function failure(string $message, int $code, array $errors = []): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
            'errors'  => $errors === [] ? (object) [] : $errors,
        ]);
    }

    protected function guard(?string $role = null): ?ResponseInterface
    {
        $userId = session()->get(self::SESSION_USER_ID);
        $userRole = session()->get(self::SESSION_ROLE);

        if ($userId === null || ! ctype_digit((string) $userId) || (int) $userId < 1 || ! is_string($userRole)) {
            return $this->failure('Silakan login terlebih dahulu.', 401);
        }

        if ($role !== null && $userRole !== $role) {
            return $this->failure('Anda tidak memiliki hak akses untuk aksi ini.', 403);
        }

        return null;
    }

    protected function currentUserId(): int
    {
        return (int) session()->get(self::SESSION_USER_ID);
    }

    protected function isAdmin(): bool
    {
        return session()->get(self::SESSION_ROLE) === 'admin';
    }

    /**
     * Catat kejadian keamanan ke tabel append-only `security_audit_logs`.
     * Tidak boleh berisi password, hash, token, session ID, atau secret.
     */
    protected function auditSecurity(
        string $action,
        ?string $targetType = null,
        int|string|null $targetId = null,
        array $metadata = [],
        ?int $actorUserId = null
    ): void {
        if ($actorUserId === null) {
            $sessionUserId = session()->get(self::SESSION_USER_ID);
            $actorUserId   = ctype_digit((string) $sessionUserId) && (int) $sessionUserId > 0
                ? (int) $sessionUserId
                : null;
        }

        model(SecurityAuditLogModel::class)->record(
            $action,
            $actorUserId,
            $targetType,
            $targetId,
            $metadata,
            $this->request->getIPAddress()
        );
    }

    /**
     * Rate limiting ringan untuk endpoint ekspor CSV per user (default 15/menit).
     */
    protected function checkExportThrottle(string $bucket, int $limit = 15): ?ResponseInterface
    {
        $throttle = service('throttler');
        $key      = 'export_' . $bucket . '_' . $this->currentUserId() . '_' . md5($this->request->getIPAddress());

        if (! $throttle->check($key, $limit, MINUTE)) {
            $this->auditSecurity('export.throttled', 'export', null, ['bucket' => $bucket]);

            return $this->failure('Terlalu banyak permintaan ekspor. Coba lagi beberapa saat lagi.', 429)
                ->setHeader('Retry-After', (string) max(1, $throttle->getTokenTime()));
        }

        return null;
    }

    /**
     * Build a UTF-8 BOM CSV download response with spreadsheet formula-injection neutralization.
     *
     * @param list<string>       $headers
     * @param list<list<mixed>>  $rows
     */
    protected function csvResponse(string $filename, array $headers, array $rows): ResponseInterface
    {
        $escapeCell = static function (mixed $value): string {
            $text = (string) ($value ?? '');
            if (
                $text !== ''
                && preg_match('/^[\s]*[=+\-@\t\r\n]/', $text) === 1
                && preg_match('/^-?\d+(?:\.\d+)?$/', $text) !== 1
            ) {
                $text = "'" . $text;
            }

            return $text;
        };

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            fputcsv($stream, array_map($escapeCell, $row));
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($csv);
    }
}
