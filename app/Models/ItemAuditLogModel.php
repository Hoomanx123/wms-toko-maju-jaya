<?php

namespace App\Models;

use CodeIgniter\Model;

class ItemAuditLogModel extends Model
{
    protected $table            = 'item_audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = ['item_id', 'item_code', 'item_name', 'user_id', 'action', 'changes_json', 'created_at'];
    protected $useTimestamps    = false;

    public function recordChange(
        ?int $itemId,
        int $userId,
        string $action,
        array $changes,
        ?string $itemCode = null,
        ?string $itemName = null
    ): void {
        if ($userId < 1 || $changes === []) {
            return;
        }

        $row = [
            'item_id'      => $itemId,
            'item_code'    => $itemCode,
            'item_name'    => $itemName,
            'user_id'      => $userId,
            'action'       => $action,
            'changes_json' => json_encode($changes, JSON_UNESCAPED_UNICODE),
            'created_at'   => date('Y-m-d H:i:s'),
        ];

        $this->insert($row);
    }

    /**
     * Isi snapshot kode & nama barang pada riwayat audit lama sebelum baris
     * barang dihapus (FK item_id memakai ON DELETE SET NULL).
     */
    public function populateSnapshot(int $itemId, string $itemCode, string $name): void
    {
        $this->db->table($this->table)
            ->where('item_id', $itemId)
            ->update([
                'item_code' => $itemCode,
                'item_name' => $name,
            ]);
    }

    /** @return list<array<string,mixed>> */
    public function forItem(int $itemId, int $limit = 30, bool $includePurchasePrice = true): array
    {
        $rows = $this->select('item_audit_logs.id, item_audit_logs.action, item_audit_logs.changes_json, item_audit_logs.created_at, users.name AS user_name')
            ->join('users', 'users.id = item_audit_logs.user_id')
            ->where('item_audit_logs.item_id', $itemId)
            ->orderBy('item_audit_logs.id', 'DESC')
            ->limit($limit)
            ->findAll();

        $filtered = [];
        foreach ($rows as $row) {
            $decoded = json_decode((string) ($row['changes_json'] ?? '[]'), true);
            $changes = is_array($decoded) ? $decoded : [];
            unset($row['changes_json']);

            if (! $includePurchasePrice) {
                unset($changes['purchase_price']);
                if ($changes === []) {
                    continue;
                }
            }

            $row['changes'] = $changes;
            $filtered[]     = $row;
        }

        return $filtered;
    }
}
