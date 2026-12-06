<?php

namespace App\Models;

use CodeIgniter\Model;

class ItemModel extends Model
{
    public const PER_PAGE  = 10;
    public const MAX_STOCK = 2147483647;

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

    public function findWithRelations(int $id): ?array
    {
        $row = $this->select(
            'items.*, categories.name AS category_name, suppliers.name AS supplier_name'
        )
            ->join('categories', 'categories.id = items.category_id')
            ->join('suppliers', 'suppliers.id = items.supplier_id')
            ->find($id);

        return $row ?: null;
    }

    /**
     * @param array{q?:mixed,category_id?:mixed,page?:mixed} $filters
     * @return array{items:list<array<string,mixed>>,pagination:array<string,int>}
     */
    public function listWithRelations(array $filters = []): array
    {
        $this->select('items.*, categories.name AS category_name, suppliers.name AS supplier_name')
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

        $page = $this->pageNumber($filters['page'] ?? 1);
        $rows = $this->orderBy('items.name', 'ASC')
            ->orderBy('items.id', 'ASC')
            ->paginate(self::PER_PAGE, 'default', $page);

        return [
            'items'      => $rows,
            'pagination' => [
                'page'       => $page,
                'per_page'   => self::PER_PAGE,
                'total'      => $this->pager->getTotal(),
                'page_count' => $this->pager->getPageCount(),
            ],
        ];
    }

    /** @return list<array<string,mixed>> */
    public function options(): array
    {
        return $this->select('id, code, name, unit, stock')
            ->orderBy('name', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /** @return list<array<string,mixed>> */
    public function lowStock(): array
    {
        return $this->db->table('items')
            ->select('items.code, items.name, items.unit, items.stock, items.min_stock, suppliers.name AS supplier_name')
            ->join('suppliers', 'suppliers.id = items.supplier_id')
            ->where('items.stock <= items.min_stock', null, false)
            ->orderBy('items.stock', 'ASC')
            ->orderBy('items.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** @return array{total_items:int,total_stock:int,low_stock_count:int,today_transactions:int} */
    public function summary(): array
    {
        $stock = $this->db->table('items')
            ->selectSum('stock', 'total_stock')
            ->get()
            ->getRowArray();

        return [
            'total_items'        => $this->countAllResults(),
            'total_stock'        => (int) ($stock['total_stock'] ?? 0),
            'low_stock_count'    => $this->db->table('items')
                ->where('stock <= min_stock', null, false)
                ->countAllResults(),
            'today_transactions' => $this->db->table('stock_transactions')
                ->where('transaction_date', date('Y-m-d'))
                ->countAllResults(),
        ];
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
}
