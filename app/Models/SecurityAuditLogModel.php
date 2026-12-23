<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Audit log keamanan append-only.
 * Tidak boleh pernah menyimpan password, hash, token, session ID, atau secret.
 */
class SecurityAuditLogModel extends Model
{
    private const SENSITIVE_KEY_PATTERN = '/password|passwd|secret|token|authorization|cookie|session/i';

    protected $table            = 'security_audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'actor_user_id',
        'action',
        'target_type',
        'target_id',
        'ip_address',
        'metadata_json',
        'created_at',
    ];
    protected $useTimestamps = false;

    public function record(
        string $action,
        ?int $actorUserId = null,
        ?string $targetType = null,
        int|string|null $targetId = null,
        array $metadata = [],
        ?string $ipAddress = null
    ): void {
        try {
            $cleanMeta = $this->sanitizeMetadata($metadata);
            $encoded   = $cleanMeta === []
                ? null
                : json_encode($cleanMeta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

            $this->insert([
                'actor_user_id' => $actorUserId !== null && $actorUserId > 0 ? $actorUserId : null,
                'action'        => mb_substr($action, 0, 64),
                'target_type'   => $targetType !== null ? mb_substr($targetType, 0, 40) : null,
                'target_id'     => $targetId !== null ? mb_substr((string) $targetId, 0, 64) : null,
                'ip_address'    => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
                'metadata_json' => $encoded !== false ? $encoded : null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Gagal menulis security_audit_logs ({action}): {error}', [
                'action' => $action,
                'error'  => $e->getMessage(),
            ]);
        }
    }

    private function sanitizeMetadata(array $metadata): array
    {
        $clean = [];
        foreach ($metadata as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY_PATTERN, $key) === 1) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitizeMetadata($value);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
