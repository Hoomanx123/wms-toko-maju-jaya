<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Dasar model master data sederhana (Kategori dan Supplier).
 *
 * Keduanya punya pola identik: daftar berpaginasi + pencarian, dropdown,
 * validasi, dan larangan hapus bila masih dipakai tabel lain (FK RESTRICT).
 * Perbedaannya cukup dinyatakan lewat method abstrak di bawah.
 */
abstract class MasterDataModel extends Model
{
    public const PER_PAGE    = 10;
    public const MAX_OPTIONS = 200;

    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Semua rule wajib dicek, termasuk saat field tidak dikirim.
    protected $cleanValidationRules = false;

    /** Field yang boleh diisi dari form. */
    abstract public function editableFields(): array;

    /** Field opsional: string kosong disimpan sebagai NULL. */
    abstract public function nullableFields(): array;

    /** Aturan validasi. $ignoreId = id yang sedang diedit (untuk cek unik). */
    abstract public function rulesFor(?int $ignoreId = null): array;

    /** Tabel dan kolom FK yang merujuk model ini: ['items' => 'category_id']. */
    abstract protected function usedBy(): array;

    /** Kolom yang dicari pada parameter ?q= */
    abstract protected function searchColumns(): array;

    /** Query dasar daftar (boleh menambah kolom turunan seperti item_count). */
    abstract protected function listQuery(): static;

    /** Pakai aturan validasi untuk operasi berikutnya. */
    public function useRules(?int $ignoreId = null): static
    {
        $this->setValidationRules($this->rulesFor($ignoreId));

        return $this;
    }

    /** True bila masih ada data lain yang merujuk (tidak boleh dihapus). */
    public function isUsed(int $id): bool
    {
        foreach ($this->usedBy() as $table => $column) {
            if ($this->db->table($table)->where($column, $id)->countAllResults() > 0) {
                return true;
            }
        }

        return false;
    }

    /** Daftar ringkas (id, name) untuk dropdown, dibatasi MAX_OPTIONS. */
    public function options(int $limit = self::MAX_OPTIONS): array
    {
        return $this->select('id, name')
            ->orderBy('name', 'ASC')
            ->findAll(max(1, min(self::MAX_OPTIONS, $limit)));
    }

    /**
     * Daftar berpaginasi dengan pencarian.
     *
     * @param array{q?:string,page?:mixed} $filters
     */
    public function listPaged(array $filters = []): array
    {
        $this->listQuery();

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $safe = $this->db->escapeLikeString($q);
            $this->groupStart();
            foreach ($this->searchColumns() as $i => $column) {
                $i === 0
                    ? $this->like($column, $safe, 'both', true)
                    : $this->orLike($column, $safe, 'both', true);
            }
            $this->groupEnd();
        }

        $page = $filters['page'] ?? 1;
        $page = (ctype_digit((string) $page) && (int) $page > 0) ? (int) $page : 1;

        $rows = $this->orderBy($this->table . '.name', 'ASC')
            ->orderBy($this->table . '.id', 'ASC')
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

    /** Satu baris dengan kolom turunan daftar. */
    public function findForShow(int $id): ?array
    {
        $row = $this->listQuery()->where($this->table . '.id', $id)->first();

        return $row ?: null;
    }

    /** Hitung jumlah barang per baris via LEFT JOIN agregat (1 pass, aman di MySQL strict). */
    protected function withItemCountJoin(string $fkColumn): static
    {
        $items = $this->db->prefixTable('items');
        $self  = $this->db->prefixTable($this->table);

        return $this->select("{$self}.*, COALESCE(item_counts.cnt, 0) AS item_count", false)
            ->join(
                "(SELECT {$fkColumn}, COUNT(*) AS cnt FROM {$items} GROUP BY {$fkColumn}) AS item_counts",
                "item_counts.{$fkColumn} = {$self}.id",
                'left',
                false
            );
    }
}
