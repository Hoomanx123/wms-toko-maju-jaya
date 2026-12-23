<?php

namespace App\Models;

use App\Libraries\ExpiryHelper;
use CodeIgniter\Model;

class ItemModel extends Model
{
    public const PER_PAGE                = 10;
    public const MAX_STOCK               = 2147483647;
    public const MAX_OPTIONS             = 200;
    public const MAX_LOW_STOCK           = 200;
    public const MAX_EXPIRING            = 200;
    public const MAX_EXPORT_ROWS         = 5000;
    public const ADMIN_RELATION_FIELDS   = 'items.*, categories.name AS category_name, suppliers.name AS supplier_name';
    public const STAFF_RELATION_FIELDS   = 'items.id, items.category_id, items.supplier_id, items.code, items.name, items.unit, items.stock, items.min_stock, items.selling_price, items.expired_at, items.created_at, items.updated_at, categories.name AS category_name, suppliers.name AS supplier_name';

    protected $table            = 'items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'category_id',
        'supplier_id',
        'code',
        'name',
        'unit',
        'stock',
        'min_stock',
        'purchase_price',
        'selling_price',
        'expired_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $cleanValidationRules = false;

    public function rulesFor(?int $ignoreId = null): array
    {
        return $this->buildRules($ignoreId, true);
    }

    public function useCreateRules(): static
    {
        $this->setValidationRules($this->buildRules(null, true));

        return $this;
    }

    public function useUpdateRules(int $ignoreId): static
    {
        $this->setValidationRules($this->buildRules($ignoreId, false));

        return $this;
    }

    public function findByCode(string $code): ?array
    {
        $row = $this->where('code', $code)->first();

        return $row ?: null;
    }

    public function findWithRelations(int $id, bool $includePurchasePrice = true): ?array
    {
        $select = $includePurchasePrice ? self::ADMIN_RELATION_FIELDS : self::STAFF_RELATION_FIELDS;
        $row    = $this->select($select)
            ->join('categories', 'categories.id = items.category_id')
            ->join('suppliers', 'suppliers.id = items.supplier_id')
            ->find($id);

        return $row ? ExpiryHelper::decorateRow($row) : null;
    }

    /**
     * @param array{q?:mixed,category_id?:mixed,stock_status?:mixed,expiry_status?:mixed,sort?:mixed,page?:mixed} $filters
     * @return array{items:list<array<string,mixed>>,pagination:array<string,int>}
     */
    public function listWithRelations(array $filters = [], bool $includePurchasePrice = true): array
    {
        $select = $includePurchasePrice ? self::ADMIN_RELATION_FIELDS : self::STAFF_RELATION_FIELDS;
        $this->applyListFilters($filters, $select);

        $page    = $this->pageNumber($filters['page'] ?? 1);
        $perPage = $this->perPageNumber($filters['per_page'] ?? self::PER_PAGE);
        $rows    = $this->paginate($perPage, 'default', $page);

        return [
            'items'      => ExpiryHelper::decorateRows($rows),
            'pagination' => [
                'page'       => $page,
                'per_page'   => $perPage,
                'total'      => $this->pager->getTotal(),
                'page_count' => $this->pager->getPageCount(),
            ],
        ];
    }

    /**
     * Export matching items bounded by MAX_EXPORT_ROWS for reports/CSV.
     *
     * @param array{q?:mixed,category_id?:mixed,stock_status?:mixed,expiry_status?:mixed,sort?:mixed} $filters
     * @return list<array<string,mixed>>
     */
    public function exportAll(array $filters = [], int $limit = self::MAX_EXPORT_ROWS): array
    {
        $this->applyListFilters(
            $filters,
            'items.code, items.name, items.unit, items.stock, items.min_stock, items.purchase_price, items.selling_price, items.expired_at, categories.name AS category_name, suppliers.name AS supplier_name'
        );

        return ExpiryHelper::decorateRows(
            $this->findAll(max(1, min(self::MAX_EXPORT_ROWS + 1, $limit)))
        );
    }

    private function applyListFilters(
        array $filters,
        string $selectColumns = 'items.*, categories.name AS category_name, suppliers.name AS supplier_name'
    ): void {
        $this->select($selectColumns)
            ->join('categories', 'categories.id = items.category_id')
            ->join('suppliers', 'suppliers.id = items.supplier_id');

        $query = $filters['q'] ?? '';
        $query = is_string($query) ? trim($query) : '';

        if ($query !== '') {
            $safe = $this->db->escapeLikeString($query);
            $this->groupStart()
                ->like('items.code', $safe, 'both', true)
                ->orLike('items.name', $safe, 'both', true)
                ->groupEnd();
        }

        $categoryId = $filters['category_id'] ?? null;
        if (is_scalar($categoryId) && ctype_digit((string) $categoryId) && (int) $categoryId > 0) {
            $this->where('items.category_id', (int) $categoryId);
        }

        $stockStatus = $filters['stock_status'] ?? null;
        if ($stockStatus === 'low') {
            $this->where('items.stock <= items.min_stock', null, false);
        } elseif ($stockStatus === 'out') {
            $this->where('items.stock', 0);
        } elseif ($stockStatus === 'ok') {
            $this->where('items.stock > items.min_stock', null, false);
        }

        $expiryStatus = $filters['expiry_status'] ?? null;
        if (is_string($expiryStatus) && in_array($expiryStatus, ExpiryHelper::VALID_FILTERS, true)) {
            $today   = ExpiryHelper::today();
            $todayStr = $today->format('Y-m-d');
            $soonStr  = $today->modify('+' . ExpiryHelper::SOON_DAYS . ' days')->format('Y-m-d');

            if ($expiryStatus === 'expired') {
                $this->where('items.expired_at IS NOT NULL', null, false)
                    ->where('items.expired_at <=', $todayStr);
            } elseif ($expiryStatus === 'expiring_soon') {
                $this->where('items.expired_at IS NOT NULL', null, false)
                    ->where('items.expired_at >', $todayStr)
                    ->where('items.expired_at <=', $soonStr);
            } elseif ($expiryStatus === 'attention') {
                $this->where('items.expired_at IS NOT NULL', null, false)
                    ->where('items.expired_at <=', $soonStr);
            } elseif ($expiryStatus === 'safe') {
                $this->where('items.expired_at IS NOT NULL', null, false)
                    ->where('items.expired_at >', $soonStr);
            } elseif ($expiryStatus === 'none') {
                $this->where('items.expired_at IS NULL', null, false);
            }
        }

        $sortMap = [
            'name_asc'     => ['items.name' => 'ASC', 'items.id' => 'ASC'],
            'name_desc'    => ['items.name' => 'DESC', 'items.id' => 'ASC'],
            'stock_asc'    => ['items.stock' => 'ASC', 'items.name' => 'ASC'],
            'stock_desc'   => ['items.stock' => 'DESC', 'items.name' => 'ASC'],
            'selling_desc' => ['items.selling_price' => 'DESC', 'items.name' => 'ASC'],
            'selling_asc'  => ['items.selling_price' => 'ASC', 'items.name' => 'ASC'],
            'newest'       => ['items.id' => 'DESC'],
        ];
        $sortKey = is_string($filters['sort'] ?? null) ? $filters['sort'] : 'name_asc';
        foreach ($sortMap[$sortKey] ?? $sortMap['name_asc'] as $col => $dir) {
            $this->orderBy($col, $dir);
        }
    }

    /** @return list<array<string,mixed>> */
    public function options(?string $q = null, ?int $limit = null): array
    {
        $builder = $this->select('id, code, name, unit, stock')
            ->orderBy('name', 'ASC')
            ->orderBy('id', 'ASC');

        $q = is_string($q) ? trim($q) : '';
        if ($q !== '') {
            $safe = $this->db->escapeLikeString($q);
            $builder->groupStart()
                ->like('code', $safe, 'both', true)
                ->orLike('name', $safe, 'both', true)
                ->groupEnd();
        }

        $cap = ($limit !== null && $limit > 0)
            ? min(self::MAX_OPTIONS, $limit)
            : self::MAX_OPTIONS;

        return $builder->findAll($cap);
    }

    /** @return list<array<string,mixed>> */
    public function lowStock(int $limit = self::MAX_LOW_STOCK): array
    {
        $rows = $this->db->table('items')
            ->select('items.id, items.code, items.name, items.unit, items.stock, items.min_stock, items.expired_at, suppliers.name AS supplier_name, suppliers.phone AS supplier_phone')
            ->join('suppliers', 'suppliers.id = items.supplier_id')
            ->where('items.stock <= items.min_stock', null, false)
            ->orderBy('items.stock', 'ASC')
            ->orderBy('items.name', 'ASC')
            ->limit(max(1, min(self::MAX_LOW_STOCK, $limit)))
            ->get()
            ->getResultArray();

        return ExpiryHelper::decorateRows($rows);
    }

    /** @return list<array<string,mixed>> */
    public function expiringItems(int $limit = 10): array
    {
        $today   = ExpiryHelper::today();
        $soonStr = $today->modify('+' . ExpiryHelper::SOON_DAYS . ' days')->format('Y-m-d');

        $rows = $this->db->table('items')
            ->select('items.id, items.code, items.name, items.unit, items.stock, items.min_stock, items.expired_at, suppliers.name AS supplier_name')
            ->join('suppliers', 'suppliers.id = items.supplier_id')
            ->where('items.expired_at IS NOT NULL', null, false)
            ->where('items.expired_at <=', $soonStr)
            ->orderBy('items.expired_at', 'ASC')
            ->orderBy('items.name', 'ASC')
            ->limit(max(1, min(self::MAX_EXPIRING, $limit)))
            ->get()
            ->getResultArray();

        return ExpiryHelper::decorateRows($rows, $today);
    }

    /** @return array{total_items:int,total_stock:int,low_stock_count:int,expired_count:int,expiring_soon_count:int,today_transactions:int,today_in:int,today_out:int,total_inventory_value?:float,total_potential_revenue?:float} */
    public function summary(bool $includeValuation = true): array
    {
        $today    = ExpiryHelper::today();
        $todayStr = $today->format('Y-m-d');
        $soonStr  = $today->modify('+' . ExpiryHelper::SOON_DAYS . ' days')->format('Y-m-d');

        $select = 'COUNT(*) AS total_items, '
            . 'COALESCE(SUM(stock), 0) AS total_stock, '
            . 'COALESCE(SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_stock_count, '
            . "COALESCE(SUM(CASE WHEN expired_at IS NOT NULL AND expired_at <= '{$todayStr}' THEN 1 ELSE 0 END), 0) AS expired_count, "
            . "COALESCE(SUM(CASE WHEN expired_at IS NOT NULL AND expired_at > '{$todayStr}' AND expired_at <= '{$soonStr}' THEN 1 ELSE 0 END), 0) AS expiring_soon_count";

        if ($includeValuation) {
            $select .= ', COALESCE(SUM(stock * purchase_price), 0) AS inventory_value, '
                . 'COALESCE(SUM(stock * selling_price), 0) AS potential_revenue';
        }

        $itemTotals = $this->db->table('items')
            ->select($select, false)
            ->get()
            ->getRowArray();

        $txToday = $this->db->table('stock_transactions')
            ->select(
                'COUNT(*) AS today_transactions, '
                . "COALESCE(SUM(CASE WHEN type = 'in' THEN quantity ELSE 0 END), 0) AS today_in, "
                . "COALESCE(SUM(CASE WHEN type = 'out' THEN quantity ELSE 0 END), 0) AS today_out",
                false
            )
            ->where('transaction_date', date('Y-m-d'))
            ->get()
            ->getRowArray();

        $result = [
            'total_items'         => (int) ($itemTotals['total_items'] ?? 0),
            'total_stock'         => (int) ($itemTotals['total_stock'] ?? 0),
            'low_stock_count'     => (int) ($itemTotals['low_stock_count'] ?? 0),
            'expired_count'       => (int) ($itemTotals['expired_count'] ?? 0),
            'expiring_soon_count' => (int) ($itemTotals['expiring_soon_count'] ?? 0),
            'today_transactions'  => (int) ($txToday['today_transactions'] ?? 0),
            'today_in'            => (int) ($txToday['today_in'] ?? 0),
            'today_out'           => (int) ($txToday['today_out'] ?? 0),
        ];

        if ($includeValuation) {
            $result['total_inventory_value']   = round((float) ($itemTotals['inventory_value'] ?? 0), 2);
            $result['total_potential_revenue'] = round((float) ($itemTotals['potential_revenue'] ?? 0), 2);
        }

        return $result;
    }

    public function hasTransactions(int $id): bool
    {
        return $this->db->table('stock_transactions')
            ->where('item_id', $id)
            ->countAllResults() > 0;
    }

    private function buildRules(?int $ignoreId, bool $includeStock): array
    {
        $uniqueCode = $ignoreId === null
            ? 'is_unique[items.code]'
            : 'is_unique[items.code,id,' . $ignoreId . ']';

        $rules = [
            'category_id' => [
                'label'  => 'Kategori',
                'rules'  => 'required|integer|greater_than[0]|is_not_unique[categories.id]',
                'errors' => [
                    'required'       => 'Kategori wajib dipilih.',
                    'integer'        => 'Kategori tidak valid.',
                    'greater_than'   => 'Kategori tidak valid.',
                    'is_not_unique'  => 'Kategori tidak ditemukan.',
                ],
            ],
            'supplier_id' => [
                'label'  => 'Supplier',
                'rules'  => 'required|integer|greater_than[0]|is_not_unique[suppliers.id]',
                'errors' => [
                    'required'       => 'Supplier wajib dipilih.',
                    'integer'        => 'Supplier tidak valid.',
                    'greater_than'   => 'Supplier tidak valid.',
                    'is_not_unique'  => 'Supplier tidak ditemukan.',
                ],
            ],
            'code' => [
                'label'  => 'Kode barang',
                'rules'  => "required|max_length[30]|regex_match[/^[A-Z0-9_-]+$/]|{$uniqueCode}",
                'errors' => [
                    'required'    => 'Kode barang wajib diisi.',
                    'max_length'  => 'Kode barang maksimal 30 karakter.',
                    'regex_match' => 'Kode barang hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
                    'is_unique'   => 'Kode barang sudah dipakai barang lain.',
                ],
            ],
            'name' => [
                'label'  => 'Nama barang',
                'rules'  => 'required|max_length[150]',
                'errors' => [
                    'required'   => 'Nama barang wajib diisi.',
                    'max_length' => 'Nama barang maksimal 150 karakter.',
                ],
            ],
            'unit' => [
                'label'  => 'Satuan',
                'rules'  => 'required|max_length[20]',
                'errors' => [
                    'required'   => 'Satuan wajib diisi.',
                    'max_length' => 'Satuan maksimal 20 karakter.',
                ],
            ],
            'min_stock' => [
                'label'  => 'Stok minimum',
                'rules'  => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[' . self::MAX_STOCK . ']',
                'errors' => [
                    'required'              => 'Stok minimum wajib diisi.',
                    'integer'               => 'Stok minimum harus berupa bilangan bulat.',
                    'greater_than_equal_to' => 'Stok minimum tidak boleh negatif.',
                    'less_than_equal_to'    => 'Stok minimum melewati batas bilangan bulat.',
                ],
            ],
            'purchase_price' => [
                'label'  => 'Harga beli',
                'rules'  => 'required|numeric|greater_than_equal_to[0]|regex_match[/^\d{1,10}(?:\.\d{1,2})?$/]',
                'errors' => [
                    'required'              => 'Harga beli wajib diisi.',
                    'numeric'               => 'Harga beli harus berupa angka.',
                    'greater_than_equal_to' => 'Harga beli tidak boleh negatif.',
                    'regex_match'           => 'Harga beli maksimal 2 angka di belakang koma.',
                ],
            ],
            'selling_price' => [
                'label'  => 'Harga jual',
                'rules'  => 'required|numeric|greater_than_equal_to[0]|regex_match[/^\d{1,10}(?:\.\d{1,2})?$/]',
                'errors' => [
                    'required'              => 'Harga jual wajib diisi.',
                    'numeric'               => 'Harga jual harus berupa angka.',
                    'greater_than_equal_to' => 'Harga jual tidak boleh negatif.',
                    'regex_match'           => 'Harga jual maksimal 2 angka di belakang koma.',
                ],
            ],
            'expired_at' => [
                'label' => 'Tanggal kadaluarsa',
                'rules' => [
                    'permit_empty',
                    static function (mixed $value, ?array $data = null, ?string &$error = null, ?string $field = null): bool {
                        if ($value === null || $value === '') {
                            return true;
                        }
                        if (! is_string($value) || ! ExpiryHelper::isValidDate($value)) {
                            $error = 'Tanggal kadaluarsa harus berupa tanggal kalender valid (YYYY-MM-DD).';

                            return false;
                        }

                        return true;
                    },
                ],
            ],
        ];

        if ($includeStock) {
            $rules['stock'] = [
                'label'  => 'Stok awal',
                'rules'  => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[' . self::MAX_STOCK . ']',
                'errors' => [
                    'required'              => 'Stok awal wajib diisi.',
                    'integer'               => 'Stok awal harus berupa bilangan bulat.',
                    'greater_than_equal_to' => 'Stok awal tidak boleh negatif.',
                    'less_than_equal_to'    => 'Stok awal melewati batas bilangan bulat.',
                ],
            ];
        }

        return $rules;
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
