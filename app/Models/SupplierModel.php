<?php

namespace App\Models;

/** Model tabel `suppliers` (Pemasok). Tabel 2.4 proposal. */
class SupplierModel extends MasterDataModel
{
    protected $table         = 'suppliers';
    protected $allowedFields = ['name', 'phone', 'address'];

    public function editableFields(): array
    {
        return ['name', 'phone', 'address'];
    }

    public function nullableFields(): array
    {
        return ['phone', 'address'];
    }

    /** Nama supplier tidak unik (proposal Tabel 2.4 tidak menetapkan UNIQUE). */
    public function rulesFor(?int $ignoreId = null): array
    {
        return [
            'name' => [
                'label'  => 'Nama supplier',
                'rules'  => 'required|max_length[100]',
                'errors' => [
                    'required'   => 'Nama supplier wajib diisi.',
                    'max_length' => 'Nama supplier maksimal 100 karakter.',
                ],
            ],
            'phone' => [
                'label'  => 'Telepon',
                'rules'  => 'permit_empty|max_length[20]|regex_match[/^[0-9+\-() ]+$/]',
                'errors' => [
                    'max_length'  => 'Telepon maksimal 20 karakter.',
                    'regex_match' => 'Telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
                ],
            ],
            'address' => [
                'label'  => 'Alamat',
                'rules'  => 'permit_empty|max_length[255]',
                'errors' => [
                    'max_length' => 'Alamat maksimal 255 karakter.',
                ],
            ],
        ];
    }

    protected function usedBy(): array
    {
        return ['items' => 'supplier_id'];
    }

    protected function searchColumns(): array
    {
        return ['suppliers.name', 'suppliers.phone', 'suppliers.address'];
    }

    protected function listQuery(): static
    {
        return $this->select('suppliers.*, ' . $this->itemCountSql('supplier_id'), false);
    }
}
