<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;

class StockTransactionModel extends Model
{
    public const PER_PAGE        = 10;
    public const MAX_EXPORT_ROWS = 5000;

    protected $table            = 'stock_transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'item_id',
        'user_id',
        'type',
        'movement_kind',
        'quantity',
        'stock_before',
        'stock_after',
        'transaction_date',
        'notes',
        'created_at',
    ];

    protected $useTimestamps = false;

    public function inputRules(): array
    {
        return [
            'item_id' => [
                'label'  => 'Barang',
                'rules'  => 'required|integer|greater_than[0]|is_not_unique[items.id]',
                'errors' => [
                    'required'      => 'Barang wajib dipilih.',
                    'integer'       => 'Barang tidak valid.',
                    'greater_than'  => 'Barang tidak valid.',
                    'is_not_unique' => 'Barang tidak ditemukan.',
                ],
            ],
            'type' => [
                'label'  => 'Jenis transaksi',
                'rules'  => 'required|in_list[in,out]',
                'errors' => [
                    'required' => 'Jenis transaksi wajib dipilih.',
                    'in_list'  => 'Jenis transaksi harus masuk atau keluar.',
                ],
            ],
            'quantity' => [
                'label'  => 'Jumlah',
                'rules'  => 'required|integer|greater_than[0]|less_than_equal_to[' . ItemModel::MAX_STOCK . ']',
                'errors' => [
                    'required'           => 'Jumlah wajib diisi.',
                    'integer'            => 'Jumlah harus berupa bilangan bulat.',
                    'greater_than'       => 'Jumlah harus lebih dari 0.',
                    'less_than_equal_to' => 'Jumlah melewati batas bilangan bulat.',
                ],
            ],
            'transaction_date' => [
                'label'  => 'Tanggal transaksi',
                'rules'  => 'required',
                'errors' => [
                    'required' => 'Tanggal transaksi tidak valid.',
                ],
            ],
            'notes' => [
                'label'  => 'Catatan',
                'rules'  => 'permit_empty|max_length[255]',
                'errors' => [
                    'max_length' => 'Catatan maksimal 255 karakter.',
                ],
            ],
        ];
    }

    /**
     * @param array{item_id?:mixed,type?:mixed,movement_kind?:mixed,q?:mixed,date_from?:mixed,date_to?:mixed,page?:mixed} $filters
     * @return array{transactions:list<array<string,mixed>>,pagination:array<string,int>}
     */
    public function history(array $filters = []): array
    {
        $this->applyHistoryFilters($filters);

        $page    = $this->pageNumber($filters['page'] ?? 1);
        $perPage = $this->perPageNumber($filters['per_page'] ?? self::PER_PAGE);
        $rows    = $this->orderBy('stock_transactions.transaction_date', 'DESC')
            ->orderBy('stock_transactions.id', 'DESC')
            ->paginate($perPage, 'default', $page);

        $this->decorateLabels($rows);

        return [
            'transactions' => $rows,
            'pagination'   => [
                'page'       => $page,
                'per_page'   => $perPage,
                'total'      => $this->pager->getTotal(),
                'page_count' => $this->pager->getPageCount(),
            ],
        ];
    }

    /**
     * Export matching transactions bounded by MAX_EXPORT_ROWS for CSV/reports.
     *
     * @param array{item_id?:mixed,type?:mixed,movement_kind?:mixed,q?:mixed,date_from?:mixed,date_to?:mixed} $filters
     * @return list<array<string,mixed>>
     */
    public function exportAll(array $filters = [], int $limit = self::MAX_EXPORT_ROWS): array
    {
        $this->applyHistoryFilters(
            $filters,
            'stock_transactions.transaction_date, stock_transactions.type, stock_transactions.movement_kind, stock_transactions.quantity, stock_transactions.stock_before, stock_transactions.stock_after, stock_transactions.notes, items.code AS item_code, items.name AS item_name, items.unit, users.name AS user_name'
        );

        $rows = $this->orderBy('stock_transactions.transaction_date', 'DESC')
            ->orderBy('stock_transactions.id', 'DESC')
            ->findAll(max(1, min(self::MAX_EXPORT_ROWS + 1, $limit)));

        $this->decorateLabels($rows);

        return $rows;
    }

    /**
     * Daily stock movement totals for the past $days days (inclusive of today).
     *
     * @return list<array{date:string,in:int,out:int}>
     */
    public function dailyTrend(int $days = 14): array
    {
        $days      = max(1, min(30, $days));
        $startDate = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $endDate   = date('Y-m-d');

        $rows = $this->db->table('stock_transactions')
            ->select('transaction_date, type, SUM(quantity) AS total_qty')
            ->where('transaction_date >=', $startDate)
            ->where('transaction_date <=', $endDate)
            ->groupBy(['transaction_date', 'type'])
            ->get()
            ->getResultArray();

        $byDate = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d          = date('Y-m-d', strtotime("-{$i} days"));
            $byDate[$d] = ['date' => $d, 'in' => 0, 'out' => 0];
        }

        foreach ($rows as $row) {
            $d    = (string) ($row['transaction_date'] ?? '');
            $type = (string) ($row['type'] ?? '');
            if (isset($byDate[$d]) && ($type === 'in' || $type === 'out')) {
                $byDate[$d][$type] = (int) ($row['total_qty'] ?? 0);
            }
        }

        return array_values($byDate);
    }

    private function applyHistoryFilters(
        array $filters,
        string $selectColumns = 'stock_transactions.*, items.code AS item_code, items.name AS item_name, items.unit, users.name AS user_name'
    ): void {
        $this->select($selectColumns)
            ->join('items', 'items.id = stock_transactions.item_id')
            ->join('users', 'users.id = stock_transactions.user_id');

        $itemId = $filters['item_id'] ?? null;
        if (is_scalar($itemId) && ctype_digit((string) $itemId) && (int) $itemId > 0) {
            $this->where('stock_transactions.item_id', (int) $itemId);
        }

        $type = $filters['type'] ?? null;
        if (is_string($type) && in_array($type, ['in', 'out'], true)) {
            $this->where('stock_transactions.type', $type);
        }

        $kind = $filters['movement_kind'] ?? null;
        if (is_string($kind) && in_array($kind, ['regular', 'opname'], true)) {
            $this->where('stock_transactions.movement_kind', $kind);
        }

        $q = $filters['q'] ?? '';
        $q = is_string($q) ? trim($q) : '';
        if ($q !== '') {
            $safe = $this->db->escapeLikeString($q);
            $this->groupStart()
                ->like('items.code', $safe, 'both', true)
                ->orLike('items.name', $safe, 'both', true)
                ->orLike('stock_transactions.notes', $safe, 'both', true)
                ->orLike('users.name', $safe, 'both', true)
                ->groupEnd();
        }

        $dateFrom  = $filters['date_from'] ?? null;
        $dateTo    = $filters['date_to'] ?? null;
        $validFrom = is_string($dateFrom) && $this->isValidDate($dateFrom);
        $validTo   = is_string($dateTo) && $this->isValidDate($dateTo);

        if ($validFrom) {
            $this->where('stock_transactions.transaction_date >=', $dateFrom);
        }
        if ($validTo) {
            $this->where('stock_transactions.transaction_date <=', $dateTo);
        }
    }

    /** @param list<array<string,mixed>> $rows */
    private function decorateLabels(array &$rows): void
    {
        foreach ($rows as &$row) {
            $isOpname           = ($row['movement_kind'] ?? 'regular') === 'opname';
            $row['movement_kind'] = $row['movement_kind'] ?? 'regular';
            $row['type_label']  = $isOpname
                ? ($row['type'] === 'in' ? 'Opname (+)' : 'Opname (−)')
                : ($row['type'] === 'in' ? 'Masuk' : 'Keluar');
        }
        unset($row);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    private function pageNumber(mixed $page): int
    {
        return is_scalar($page) && ctype_digit((string) $page) && (int) $page > 0
            ? (int) $page
            : 1;
    }

    private function perPageNumber(mixed $perPage): int
    {
        if (is_scalar($perPage) && ctype_digit((string) $perPage)) {
            $n = (int) $perPage;
            if ($n >= 1) {
                return min(200, $n);
            }
        }

        return self::PER_PAGE;
    }
}
