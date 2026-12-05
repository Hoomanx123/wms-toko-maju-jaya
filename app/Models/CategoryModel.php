<?php

namespace App\Models;

/** Model tabel `categories` (Kategori Barang). Tabel 2.3 proposal. */
class CategoryModel extends MasterDataModel
{
    protected $table         = 'categories';
    protected $allowedFields = ['name', 'description'];

    public function editableFields(): array
    {
        return ['name', 'description'];
    }

    public function nullableFields(): array
    {
        return ['description'];
    }

    public function rulesFor(?int $ignoreId = null): array
    {
        $unique = $ignoreId === null
            ? 'is_unique[categories.name]'
            : 'is_unique[categories.name,id,' . $ignoreId . ']';

        return [
            'name' => [
                'label'  => 'Nama kategori',
                'rules'  => "required|max_length[100]|{$unique}",
                'errors' => [
                    'required'   => 'Nama kategori wajib diisi.',
                    'max_length' => 'Nama kategori maksimal 100 karakter.',
                    'is_unique'  => 'Nama kategori sudah dipakai.',
                ],
            ],
            'description' => [
                'label'  => 'Keterangan',
                'rules'  => 'permit_empty|max_length[255]',
                'errors' => [
                    'max_length' => 'Keterangan maksimal 255 karakter.',
                ],
            ],
        ];
    }

    protected function usedBy(): array
    {
        return ['items' => 'category_id'];
    }

    protected function searchColumns(): array
    {
        return ['categories.name', 'categories.description'];
    }

    protected function listQuery(): static
    {
        return $this->select('categories.*, ' . $this->itemCountSql('category_id'), false);
    }
}
