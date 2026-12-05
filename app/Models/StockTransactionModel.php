<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;

class StockTransactionModel extends Model
{
    public const PER_PAGE = 10;

    protected $table            = 'stock_transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'item_id',
        'user_id',
        'type',
        'quantity',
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
     * @param array{item_id?:mixed,type?:mixed,date_from?:mixed,date_to?:mixed,page?:mixed} $filters
     * @return array{transactions:list<array<string,mixed>>,pagination:array<string,int>}
     */
    public function history(array $filters = []): array
    {
        $this->select(
            'stock_transactions.*, items.code AS item_code, items.name AS item_name, items.unit, users.name AS user_name'
        )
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

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo   = $filters['date_to'] ?? null;
        $validFrom = is_string($dateFrom) && $this->isValidDate($dateFrom);
        $validTo   = is_string($dateTo) && $this->isValidDate($dateTo);

        if ($validFrom && $validTo && $dateFrom > $dateTo) {
            $validFrom = false;
            $validTo   = false;
        }
        if ($validFrom) {
            $this->where('stock_transactions.transaction_date >=', $dateFrom);
        }
        if ($validTo) {
            $this->where('stock_transactions.transaction_date <=', $dateTo);
        }

        $page = $this->pageNumber($filters['page'] ?? 1);
        $rows = $this->orderBy('stock_transactions.transaction_date', 'DESC')
            ->orderBy('stock_transactions.id', 'DESC')
            ->paginate(self::PER_PAGE, 'default', $page);

        foreach ($rows as &$row) {
            $row['type_label'] = $row['type'] === 'in' ? 'Masuk' : 'Keluar';
        }
        unset($row);

        return [
            'transactions' => $rows,
            'pagination'   => [
                'page'       => $page,
                'per_page'   => self::PER_PAGE,
                'total'      => $this->pager->getTotal(),
                'page_count' => $this->pager->getPageCount(),
            ],
        ];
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
}
