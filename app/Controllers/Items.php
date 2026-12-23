<?php

namespace App\Controllers;

use App\Libraries\ExpiryHelper;
use App\Models\ItemAuditLogModel;
use App\Models\ItemModel;
use App\Models\StockTransactionModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

class Items extends ApiController
{
    private ItemModel $items;
    private ItemAuditLogModel $auditLogs;

    public function __construct()
    {
        $this->items     = new ItemModel();
        $this->auditLogs = new ItemAuditLogModel();
    }

    public function index(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->listWithRelations([
            'q'             => $this->request->getGet('q'),
            'category_id'   => $this->request->getGet('category_id'),
            'stock_status'  => $this->request->getGet('stock_status'),
            'expiry_status' => $this->request->getGet('expiry_status'),
            'sort'          => $this->request->getGet('sort'),
            'page'          => $this->request->getGet('page'),
            'per_page'      => $this->request->getGet('per_page'),
        ], $this->isAdmin()));
    }

    public function export(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        if ($limited = $this->checkExportThrottle('items')) {
            return $limited;
        }

        $rows = $this->items->exportAll([
            'q'             => $this->request->getGet('q'),
            'category_id'   => $this->request->getGet('category_id'),
            'stock_status'  => $this->request->getGet('stock_status'),
            'expiry_status' => $this->request->getGet('expiry_status'),
            'sort'          => $this->request->getGet('sort'),
        ], ItemModel::MAX_EXPORT_ROWS + 1);

        if (count($rows) > ItemModel::MAX_EXPORT_ROWS) {
            return $this->failure(
                'Data terlalu besar untuk diekspor sekaligus (maksimal ' . ItemModel::MAX_EXPORT_ROWS . ' baris). Persempit filter terlebih dahulu.',
                422
            );
        }

        $csvRows = array_map(static function (array $row): array {
            $stock = (int) ($row['stock'] ?? 0);
            $buy   = (float) ($row['purchase_price'] ?? 0);
            $sell  = (float) ($row['selling_price'] ?? 0);

            return [
                $row['code'] ?? '',
                $row['name'] ?? '',
                $row['category_name'] ?? '',
                $row['supplier_name'] ?? '',
                $row['unit'] ?? '',
                $stock,
                (int) ($row['min_stock'] ?? 0),
                $buy,
                $sell,
                round($stock * $buy, 2),
                $row['expired_at'] ?? '',
                ExpiryHelper::statusLabel((string) ($row['expiry_status'] ?? 'none')),
            ];
        }, $rows);

        return $this->csvResponse(
            'laporan-stok-barang-' . date('Ymd') . '.csv',
            ['Kode', 'Nama Barang', 'Kategori', 'Supplier', 'Satuan', 'Stok', 'Stok Minimum', 'Harga Beli', 'Harga Jual', 'Nilai Inventaris', 'Kadaluarsa', 'Status Kadaluarsa'],
            $csvRows
        );
    }

    public function history(int $id): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $isAdmin = $this->isAdmin();
        $item    = $this->items->findWithRelations($id, $isAdmin);
        if ($item === null) {
            return $this->failure('Barang tidak ditemukan.', 404);
        }

        $txPage    = $this->request->getGet('tx_page') ?? 1;
        $txPerPage = $this->request->getGet('tx_per_page') ?? 20;

        $txModel  = new StockTransactionModel();
        $txResult = $txModel->history([
            'item_id'  => $id,
            'page'     => $txPage,
            'per_page' => $txPerPage,
        ]);
        $audits = $this->auditLogs->forItem($id, 30, $isAdmin);

        return $this->success([
            'item'                    => $item,
            'transactions'            => $txResult['transactions'],
            'transactions_pagination' => $txResult['pagination'],
            'audit_logs'              => $audits,
        ]);
    }

    public function show(int $id): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $item = $this->items->findWithRelations($id, $this->isAdmin());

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

        $created = $this->items->findWithRelations((int) $id);
        $createChanges = [
            'code'           => ['old' => null, 'new' => $data['code'] ?? ''],
            'name'           => ['old' => null, 'new' => $data['name'] ?? ''],
            'stock'          => ['old' => null, 'new' => $data['stock'] ?? 0],
            'min_stock'      => ['old' => null, 'new' => $data['min_stock'] ?? 0],
            'purchase_price' => ['old' => null, 'new' => $data['purchase_price'] ?? 0],
            'selling_price'  => ['old' => null, 'new' => $data['selling_price'] ?? 0],
        ];
        if (($data['expired_at'] ?? null) !== null) {
            $createChanges['expired_at'] = ['old' => null, 'new' => $data['expired_at']];
        }
        $this->auditLogs->recordChange((int) $id, $this->currentUserId(), 'create', $createChanges, (string) ($data['code'] ?? ''), (string) ($data['name'] ?? ''));

        $this->auditSecurity('item.created', 'item', (int) $id, [
            'code' => $data['code'] ?? '',
            'name' => $data['name'] ?? '',
        ]);

        return $this->success(
            ['item' => $created],
            'Barang berhasil ditambahkan.',
            201
        );
    }

    public function update(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $existing = $this->items->find($id);
        if ($existing === null) {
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

        $changes    = [];
        $intFields  = ['category_id', 'supplier_id', 'min_stock'];
        $decFields  = ['purchase_price', 'selling_price'];
        foreach (['code', 'name', 'category_id', 'supplier_id', 'unit', 'min_stock', 'purchase_price', 'selling_price', 'expired_at'] as $field) {
            if ($field === 'expired_at' && ! array_key_exists('expired_at', $data)) {
                continue;
            }
            $rawOld = $existing[$field] ?? null;
            $rawNew = $data[$field] ?? null;
            if (in_array($field, $intFields, true)) {
                $changed = (int) $rawOld !== (int) $rawNew;
            } elseif (in_array($field, $decFields, true)) {
                $changed = number_format((float) $rawOld, 2, '.', '') !== number_format((float) $rawNew, 2, '.', '');
            } else {
                $changed = (string) ($rawOld ?? '') !== (string) ($rawNew ?? '');
            }
            if ($changed) {
                $changes[$field] = ['old' => $rawOld, 'new' => $rawNew];
            }
        }
        if ($changes !== []) {
            $this->auditLogs->recordChange(
                $id,
                $this->currentUserId(),
                'update',
                $changes,
                (string) ($data['code'] ?? $existing['code'] ?? ''),
                (string) ($data['name'] ?? $existing['name'] ?? '')
            );
            $this->auditSecurity('item.updated', 'item', $id, [
                'code'   => $data['code'] ?? $existing['code'] ?? '',
                'fields' => array_keys($changes),
            ]);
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

        $existing = $this->items->find($id);
        if ($existing === null) {
            return $this->failure('Barang tidak ditemukan.', 404);
        }

        $message = 'Barang tidak dapat dihapus karena sudah memiliki transaksi stok.';
        if ($this->items->hasTransactions($id)) {
            return $this->failure($message, 409);
        }

        // Isi snapshot kode/nama pada log lama sebelum delete agar jejak tetap bermakna
        $itemCode = (string) ($existing['code'] ?? '');
        $itemName = (string) ($existing['name'] ?? '');
        $this->auditLogs->populateSnapshot($id, $itemCode, $itemName);

        try {
            $deleted = $this->items->delete($id);
        } catch (DatabaseException) {
            $deleted = false;
        }

        if ($deleted === false) {
            return $this->failure($message, 409);
        }

        $this->auditLogs->recordChange(null, $this->currentUserId(), 'delete', [
            'code' => ['old' => $itemCode, 'new' => null],
            'name' => ['old' => $itemName, 'new' => null],
        ], $itemCode, $itemName);

        $this->auditSecurity('item.deleted', 'item', $id, [
            'code' => $itemCode,
            'name' => $itemName,
        ]);

        return $this->success(null, 'Barang berhasil dihapus.');
    }

    public function lowStock(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->lowStock());
    }

    public function expiring(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->expiringItems(10));
    }

    public function summary(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->summary($this->isAdmin()));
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

        // Pada update, jika key expired_at tidak dikirim, biarkan nilai lama tetap utuh.
        if ($includeStock || array_key_exists('expired_at', $input)) {
            $data['expired_at'] = ExpiryHelper::normalize($input['expired_at'] ?? null);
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
