<?php

namespace App\Controllers;

use App\Models\ItemModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

class Items extends ApiController
{
    private ItemModel $items;

    public function __construct()
    {
        $this->items = new ItemModel();
    }

    public function index(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->listWithRelations([
            'q'          => $this->request->getGet('q'),
            'category_id'=> $this->request->getGet('category_id'),
            'page'       => $this->request->getGet('page'),
        ]));
    }

    public function show(int $id): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $item = $this->items->findWithRelations($id);

        return $item
            ? $this->success(['item' => $item])
            : $this->failure('Barang tidak ditemukan.', 404);
    }

    public function create(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $data = $this->payload($input, true);
        $this->items->useCreateRules();

        try {
            $id = $this->items->insert($data);
        } catch (DatabaseException) {
            if ($this->codeConflicts($data)) {
                return $this->failure('Data barang tidak valid.', 422, [
                    'code' => 'Kode barang sudah dipakai barang lain.',
                ]);
            }

            return $this->failure('Data barang bentrok dengan data lain.', 409);
        }

        if ($id === false) {
            $errors = $this->items->errors();
            if ($errors === [] && $this->codeConflicts($data)) {
                $errors['code'] = 'Kode barang sudah dipakai barang lain.';
            }

            if ($errors === []) {
                return $this->failure('Barang gagal disimpan ke database.', 500);
            }

            return $this->failure('Data barang tidak valid.', 422, $errors);
        }

        return $this->success(
            ['item' => $this->items->findWithRelations((int) $id)],
            'Barang berhasil ditambahkan.',
            201
        );
    }

    public function update(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        if ($this->items->find($id) === null) {
            return $this->failure('Barang tidak ditemukan.', 404);
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $data = $this->payload($input, false);
        $this->items->useUpdateRules($id);

        try {
            $updated = $this->items->update($id, $data);
        } catch (DatabaseException) {
            if ($this->codeConflicts($data, $id)) {
                return $this->failure('Data barang tidak valid.', 422, [
                    'code' => 'Kode barang sudah dipakai barang lain.',
                ]);
            }

            return $this->failure('Data barang bentrok dengan data lain.', 409);
        }

        if ($updated === false) {
            $errors = $this->items->errors();
            if ($errors === [] && $this->codeConflicts($data, $id)) {
                $errors['code'] = 'Kode barang sudah dipakai barang lain.';
            }

            if ($errors === []) {
                return $this->failure('Perubahan barang gagal disimpan ke database.', 500);
            }

            return $this->failure('Data barang tidak valid.', 422, $errors);
        }

        return $this->success(
            ['item' => $this->items->findWithRelations($id)],
            'Barang berhasil diperbarui.'
        );
    }

    public function delete(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        if ($this->items->find($id) === null) {
            return $this->failure('Barang tidak ditemukan.', 404);
        }

        $message = 'Barang tidak dapat dihapus karena sudah memiliki transaksi stok.';
        if ($this->items->hasTransactions($id)) {
            return $this->failure($message, 409);
        }

        try {
            $deleted = $this->items->delete($id);
        } catch (DatabaseException) {
            $deleted = false;
        }

        if ($deleted === false) {
            return $this->failure($message, 409);
        }

        return $this->success(null, 'Barang berhasil dihapus.');
    }

    public function lowStock(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->lowStock());
    }

    public function summary(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->summary());
    }

    private function payload(array $input, bool $includeStock): array
    {
        $fields = [
            'category_id',
            'supplier_id',
            'code',
            'name',
            'unit',
            'min_stock',
            'purchase_price',
            'selling_price',
        ];
        if ($includeStock) {
            $fields[] = 'stock';
        }

        $data = [];
        foreach ($fields as $field) {
            $value = $input[$field] ?? null;

            if (! is_scalar($value)) {
                $value = null;
            }
            if ($field === 'code' && is_scalar($value)) {
                $value = strtoupper((string) $value);
            }
            if ($includeStock && $field === 'stock' && ($value === null || $value === '')) {
                $value = 0;
            }

            $data[$field] = $value;
        }

        return $data;
    }

    private function codeConflicts(array $data, ?int $ignoreId = null): bool
    {
        $code = $data['code'] ?? null;
        if (! is_string($code) || $code === '') {
            return false;
        }

        $existing = $this->items->findByCode($code);

        return $existing !== null && (int) $existing['id'] !== $ignoreId;
    }
}
