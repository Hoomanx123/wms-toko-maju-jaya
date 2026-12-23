<?php

namespace App\Controllers;

use App\Models\MasterDataModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dasar CRUD master data (Kategori dan Supplier), Backend 1.
 *
 * Hak akses (Tabel 1.1 proposal, baris "CRUD Master Data"):
 *   Admin : daftar, detail, tambah, ubah, hapus
 *   Staff : hanya `options` (isi dropdown), tanpa data lain
 *
 * Penghapusan data yang masih dipakai barang ditolak 409 (selaras FK ON DELETE RESTRICT).
 */
abstract class MasterDataController extends ApiController
{
    protected MasterDataModel $model;

    /** Nama untuk pesan, misalnya "Kategori". */
    abstract protected function label(): string;

    /** Kunci pembungkus JSON tunggal, misalnya "category". */
    abstract protected function resourceKey(): string;

    /** GET {resource}?q=&page= : daftar berpaginasi (Admin). */
    public function index(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        return $this->success($this->model->listPaged([
            'q'    => $this->request->getGet('q'),
            'page' => $this->request->getGet('page'),
        ]));
    }

    /** GET {resource}/options : [{id, name}] untuk dropdown (Admin dan Staff). */
    public function options(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->model->options());
    }

    /** GET {resource}/(id) : detail (Admin). */
    public function show(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $row = $this->model->findForShow($id);

        return $row ? $this->success([$this->resourceKey() => $row]) : $this->failure($this->label() . ' tidak ditemukan.', 404);
    }

    /** POST {resource} : tambah (Admin). */
    public function create(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $payload = $this->payload($input);
        try {
            $id = $this->model->useRules()->insert($payload);
        } catch (DatabaseException) {
            return $this->failure('Data bentrok dengan data lain. Silakan coba lagi.', 409);
        }

        if ($id === false) {
            return $this->failure('Data ' . strtolower($this->label()) . ' tidak valid.', 422, $this->model->errors());
        }

        $this->auditSecurity($this->resourceKey() . '.created', $this->resourceKey(), (int) $id, [
            'name' => $payload['name'] ?? null,
        ]);

        return $this->success([$this->resourceKey() => $this->model->findForShow((int) $id)], $this->label() . ' berhasil ditambahkan.', 201);
    }

    /** POST {resource}/(id)/update : ubah (Admin). */
    public function update(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $existing = $this->model->find($id);
        if ($existing === null) {
            return $this->failure($this->label() . ' tidak ditemukan.', 404);
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $payload = $this->payload($input);
        try {
            $ok = $this->model->useRules($id)->update($id, $payload);
        } catch (DatabaseException) {
            return $this->failure('Data bentrok dengan data lain. Silakan coba lagi.', 409);
        }

        if ($ok === false) {
            return $this->failure('Data ' . strtolower($this->label()) . ' tidak valid.', 422, $this->model->errors());
        }

        $this->auditSecurity($this->resourceKey() . '.updated', $this->resourceKey(), $id, [
            'old_name' => $existing['name'] ?? null,
            'new_name' => $payload['name'] ?? null,
        ]);

        return $this->success([$this->resourceKey() => $this->model->findForShow($id)], $this->label() . ' berhasil diperbarui.');
    }

    /** POST {resource}/(id)/delete : hapus (Admin), ditolak bila masih dipakai barang. */
    public function delete(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $existing = $this->model->find($id);
        if ($existing === null) {
            return $this->failure($this->label() . ' tidak ditemukan.', 404);
        }

        $message = $this->label() . ' tidak dapat dihapus karena masih dipakai oleh data barang.';

        if ($this->model->isUsed($id)) {
            return $this->failure($message, 409);
        }

        // Di production DBDebug=false: pelanggaran FK mengembalikan false, bukan melempar exception.
        try {
            $deleted = $this->model->delete($id);
        } catch (DatabaseException) {
            $deleted = false;
        }

        if ($deleted === false) {
            return $this->failure($message, 409);
        }

        $this->auditSecurity($this->resourceKey() . '.deleted', $this->resourceKey(), $id, [
            'name' => $existing['name'] ?? null,
        ]);

        return $this->success(null, $this->label() . ' berhasil dihapus.');
    }

    /** Ambil hanya field yang boleh diubah. Nilai non-skalar dianggap kosong; string kosong pada field opsional menjadi NULL. */
    private function payload(array $input): array
    {
        $data = [];

        foreach ($this->model->editableFields() as $field) {
            $value = $input[$field] ?? null;

            if (! is_scalar($value)) {
                $value = null;
            }
            if (is_string($value) && $value === '' && in_array($field, $this->model->nullableFields(), true)) {
                $value = null;
            }

            $data[$field] = $value;
        }

        return $data;
    }
}
