<?php

namespace App\Libraries;

use App\Models\ItemModel;
use App\Models\SecurityAuditLogModel;
use App\Models\StockTransactionModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use DateTimeImmutable;
use Throwable;

class StockService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Record a stock movement atomically.
     *
     * @return array{ok:bool,status:int,message:string,errors:array,data?:array}
     */
    public function record(array $input, int $userId): array
    {
        $today = date('Y-m-d');
        $rawDate = $input['transaction_date'] ?? null;
        if (! array_key_exists('transaction_date', $input) || $rawDate === null || $rawDate === '') {
            $date = $today;
        } elseif (is_string($rawDate)) {
            $date = trim($rawDate);
            if ($date === '') {
                $date = $today;
            }
        } else {
            $date = '';
        }

        $rawNotes = $input['notes'] ?? null;
        $notes = is_string($rawNotes) ? trim($rawNotes) : null;
        if ($notes === '') {
            $notes = null;
        }

        $data = [
            'item_id'          => $this->scalarInput($input['item_id'] ?? null),
            'type'             => is_string($input['type'] ?? null) ? trim($input['type']) : '',
            'quantity'         => $this->scalarInput($input['quantity'] ?? null),
            'transaction_date' => $date,
            'notes'            => $notes,
        ];

        $model     = new StockTransactionModel();
        $validator = \Config\Services::validation(null, false);
        $validator->setRules($model->inputRules());

        if (! $validator->run($data)) {
            return $this->failure(422, 'Data transaksi tidak valid.', $validator->getErrors());
        }

        if (! $this->isValidDate($date)) {
            return $this->failure(422, 'Data transaksi tidak valid.', [
                'transaction_date' => 'Tanggal transaksi harus berupa tanggal YYYY-MM-DD yang valid.',
            ]);
        }

        if (! $this->isWithinReasonableDateRange($date)) {
            return $this->failure(422, 'Data transaksi tidak valid.', [
                'transaction_date' => 'Tanggal transaksi di luar rentang yang diizinkan (2000-01-01 s.d. besok).',
            ]);
        }

        if (array_key_exists('notes', $input) && $input['notes'] !== null && ! is_string($input['notes'])) {
            return $this->failure(422, 'Data transaksi tidak valid.', [
                'notes' => 'Catatan harus berupa teks.',
            ]);
        }

        $itemId   = $this->positiveInt($data['item_id']);
        $quantity = $this->positiveInt($data['quantity']);
        if ($itemId === null) {
            return $this->failure(422, 'Data transaksi tidak valid.', ['item_id' => 'Barang tidak valid.']);
        }
        if ($quantity === null) {
            return $this->failure(422, 'Data transaksi tidak valid.', ['quantity' => 'Jumlah harus bilangan bulat positif.']);
        }

        if (! $this->db->transBegin()) {
            return $this->failure(500, 'Transaksi database tidak dapat dimulai.');
        }

        try {
            if ($this->db->table('users')->where('id', $userId)->countAllResults() === 0) {
                $this->db->transRollback();

                return $this->failure(422, 'Pengguna pencatat tidak valid.', [
                    'user_id' => 'Pengguna pencatat tidak ditemukan.',
                ]);
            }

            $table = $this->db->prefixTable('items');
            $lock  = $this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
            $query = $this->db->query(
                "SELECT id, code, name, unit, stock, min_stock FROM {$table} WHERE id = ?" . $lock,
                [$itemId]
            );

            if ($query === false) {
                $this->db->transRollback();

                return $this->failure(500, 'Data barang gagal dibaca dari database.');
            }

            $item = $query->getRowArray();
            if ($item === null) {
                $this->db->transRollback();

                return $this->failure(422, 'Data transaksi tidak valid.', [
                    'item_id' => 'Barang tidak ditemukan.',
                ]);
            }

            $before = (int) $item['stock'];
            if ($data['type'] === 'out' && $quantity > $before) {
                $this->db->transRollback();

                return $this->failure(422, 'Stok tidak mencukupi.', [
                    'quantity' => "Sisa stok {$item['name']}: {$before} {$item['unit']}.",
                ]);
            }
            if ($data['type'] === 'in' && $quantity > ItemModel::MAX_STOCK - $before) {
                $this->db->transRollback();

                return $this->failure(422, 'Jumlah transaksi melewati batas stok.', [
                    'quantity' => 'Stok setelah transaksi melewati batas bilangan bulat.',
                ]);
            }

            $after = $data['type'] === 'in' ? $before + $quantity : $before - $quantity;
            $updated = $this->db->table('items')
                ->where('id', $itemId)
                ->where('stock', $before)
                ->update([
                    'stock'      => $after,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($updated === false || $this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return $this->failure(500, 'Perubahan stok gagal disimpan.');
            }

            $createdAt = date('Y-m-d H:i:s');
            $inserted  = $this->db->table('stock_transactions')->insert([
                'item_id'          => $itemId,
                'user_id'          => $userId,
                'type'             => $data['type'],
                'movement_kind'    => 'regular',
                'quantity'         => $quantity,
                'stock_before'     => $before,
                'stock_after'      => $after,
                'transaction_date' => $date,
                'notes'            => $notes,
                'created_at'       => $createdAt,
            ]);

            if ($inserted === false) {
                $this->db->transRollback();

                return $this->failure(500, 'Riwayat transaksi gagal disimpan.');
            }

            if (! $this->db->transStatus()) {
                $this->db->transRollback();

                return $this->failure(500, 'Transaksi database gagal diselesaikan.');
            }

            if (! $this->db->transCommit()) {
                $this->db->transRollback();

                return $this->failure(500, 'Transaksi database gagal disimpan.');
            }

            $lowStock = $after <= (int) $item['min_stock'];

            return [
                'ok'      => true,
                'status'  => 201,
                'message' => $lowStock
                    ? 'Transaksi berhasil dicatat. Stok barang menipis.'
                    : 'Transaksi berhasil dicatat.',
                'errors'  => [],
                'data'    => [
                    'transaction' => [
                        'id'               => (int) $this->db->insertID(),
                        'item_id'          => $itemId,
                        'user_id'          => $userId,
                        'type'             => $data['type'],
                        'movement_kind'    => 'regular',
                        'type_label'       => $data['type'] === 'in' ? 'Masuk' : 'Keluar',
                        'quantity'         => $quantity,
                        'stock_before'     => $before,
                        'stock_after'      => $after,
                        'transaction_date' => $date,
                        'notes'            => $notes,
                        'created_at'       => $createdAt,
                    ],
                    'item' => [
                        'id'          => (int) $item['id'],
                        'code'        => $item['code'],
                        'name'        => $item['name'],
                        'unit'        => $item['unit'],
                        'stock_before'=> $before,
                        'stock_after' => $after,
                        'low_stock'   => $lowStock,
                    ],
                ],
            ];
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Record a physical stock opname / adjustment atomically.
     *
     * @return array{ok:bool,status:int,message:string,errors:array,data?:array}
     */
    public function opname(array $input, int $userId): array
    {
        $today   = date('Y-m-d');
        $rawDate = $input['transaction_date'] ?? null;
        if (! array_key_exists('transaction_date', $input) || $rawDate === null || $rawDate === '') {
            $date = $today;
        } elseif (is_string($rawDate)) {
            $date = trim($rawDate);
            if ($date === '') {
                $date = $today;
            }
        } else {
            $date = '';
        }

        $reason   = is_string($input['reason'] ?? null) ? trim($input['reason']) : '';
        $rawNotes = $input['notes'] ?? null;
        $notes    = is_string($rawNotes) ? trim($rawNotes) : null;
        if ($notes === '') {
            $notes = null;
        }

        $data = [
            'item_id'          => $this->scalarInput($input['item_id'] ?? null),
            'actual_stock'     => $this->scalarInput($input['actual_stock'] ?? null),
            'reason'           => $reason,
            'transaction_date' => $date,
        ];

        $validator = \Config\Services::validation(null, false);
        $validator->setRules([
            'item_id' => [
                'rules'  => 'required|integer|greater_than[0]|is_not_unique[items.id]',
                'errors' => [
                    'required'      => 'Barang wajib dipilih.',
                    'integer'       => 'Barang tidak valid.',
                    'greater_than'  => 'Barang tidak valid.',
                    'is_not_unique' => 'Barang tidak ditemukan.',
                ],
            ],
            'actual_stock' => [
                'rules'  => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[' . ItemModel::MAX_STOCK . ']',
                'errors' => [
                    'required'              => 'Stok fisik wajib diisi.',
                    'integer'               => 'Stok fisik harus berupa bilangan bulat.',
                    'greater_than_equal_to' => 'Stok fisik tidak boleh negatif.',
                    'less_than_equal_to'    => 'Stok fisik melewati batas bilangan bulat.',
                ],
            ],
            'reason' => [
                'rules'  => 'required|max_length[120]',
                'errors' => [
                    'required'   => 'Alasan penyesuaian wajib diisi.',
                    'max_length' => 'Alasan maksimal 120 karakter.',
                ],
            ],
        ]);

        if (! $validator->run($data)) {
            return $this->failure(422, 'Data stock opname tidak valid.', $validator->getErrors());
        }

        if (! $this->isValidDate($date)) {
            return $this->failure(422, 'Data stock opname tidak valid.', [
                'transaction_date' => 'Tanggal opname harus berupa tanggal YYYY-MM-DD yang valid.',
            ]);
        }

        if (! $this->isWithinReasonableDateRange($date)) {
            return $this->failure(422, 'Data stock opname tidak valid.', [
                'transaction_date' => 'Tanggal opname di luar rentang yang diizinkan (2000-01-01 s.d. besok).',
            ]);
        }

        if (array_key_exists('notes', $input) && $input['notes'] !== null && ! is_string($input['notes'])) {
            return $this->failure(422, 'Data stock opname tidak valid.', [
                'notes' => 'Catatan harus berupa teks.',
            ]);
        }

        $itemId      = $this->positiveInt($data['item_id']);
        $actualStock = $this->nonNegativeInt($data['actual_stock']);
        if ($itemId === null) {
            return $this->failure(422, 'Data stock opname tidak valid.', ['item_id' => 'Barang tidak valid.']);
        }
        if ($actualStock === null) {
            return $this->failure(422, 'Data stock opname tidak valid.', ['actual_stock' => 'Stok fisik tidak valid.']);
        }

        if (! $this->db->transBegin()) {
            return $this->failure(500, 'Transaksi database tidak dapat dimulai.');
        }

        try {
            if ($this->db->table('users')->where('id', $userId)->countAllResults() === 0) {
                $this->db->transRollback();

                return $this->failure(422, 'Pengguna pencatat tidak valid.', [
                    'user_id' => 'Pengguna pencatat tidak ditemukan.',
                ]);
            }

            $table = $this->db->prefixTable('items');
            $lock  = $this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
            $query = $this->db->query(
                "SELECT id, code, name, unit, stock, min_stock FROM {$table} WHERE id = ?" . $lock,
                [$itemId]
            );

            $item = $query ? $query->getRowArray() : null;
            if ($item === null) {
                $this->db->transRollback();

                return $this->failure(422, 'Data stock opname tidak valid.', ['item_id' => 'Barang tidak ditemukan.']);
            }

            $before = (int) $item['stock'];
            $diff   = $actualStock - $before;
            if ($diff === 0) {
                $this->db->transRollback();

                return $this->failure(422, 'Stok fisik sudah sama dengan stok sistem.', [
                    'actual_stock' => 'Tidak ada selisih stok untuk disesuaikan.',
                ]);
            }

            $type          = $diff > 0 ? 'in' : 'out';
            $quantity      = abs($diff);
            $combinedNotes = mb_substr("[Opname: {$reason}]" . ($notes !== null ? " {$notes}" : ''), 0, 255);

            $updated = $this->db->table('items')
                ->where('id', $itemId)
                ->where('stock', $before)
                ->update([
                    'stock'      => $actualStock,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($updated === false || $this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return $this->failure(500, 'Penyesuaian stok gagal disimpan.');
            }

            $createdAt = date('Y-m-d H:i:s');
            $inserted  = $this->db->table('stock_transactions')->insert([
                'item_id'          => $itemId,
                'user_id'          => $userId,
                'type'             => $type,
                'movement_kind'    => 'opname',
                'quantity'         => $quantity,
                'stock_before'     => $before,
                'stock_after'      => $actualStock,
                'transaction_date' => $date,
                'notes'            => $combinedNotes,
                'created_at'       => $createdAt,
            ]);

            if ($inserted === false || ! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();

                return $this->failure(500, 'Riwayat stock opname gagal disimpan.');
            }

            $txId    = (int) $this->db->insertID();
            $request = service('request');
            $ip      = $request instanceof IncomingRequest ? $request->getIPAddress() : null;
            model(SecurityAuditLogModel::class)->record(
                'stock.opname',
                $userId,
                'item',
                $itemId,
                [
                    'transaction_id' => $txId,
                    'code'           => $item['code'],
                    'type'           => $type,
                    'quantity'       => $quantity,
                    'stock_before'   => $before,
                    'stock_after'    => $actualStock,
                    'reason'         => $reason,
                ],
                $ip
            );

            $lowStock = $actualStock <= (int) $item['min_stock'];

            return [
                'ok'      => true,
                'status'  => 201,
                'message' => $lowStock
                    ? 'Stock opname berhasil dicatat. Stok barang menipis.'
                    : 'Stock opname berhasil dicatat.',
                'errors'  => [],
                'data'    => [
                    'transaction' => [
                        'id'               => $txId,
                        'item_id'          => $itemId,
                        'user_id'          => $userId,
                        'type'             => $type,
                        'movement_kind'    => 'opname',
                        'type_label'       => $type === 'in' ? 'Opname (+)' : 'Opname (−)',
                        'quantity'         => $quantity,
                        'stock_before'     => $before,
                        'stock_after'      => $actualStock,
                        'transaction_date' => $date,
                        'notes'            => $combinedNotes,
                        'created_at'       => $createdAt,
                    ],
                    'item' => [
                        'id'           => (int) $item['id'],
                        'code'         => $item['code'],
                        'name'         => $item['name'],
                        'unit'         => $item['unit'],
                        'stock_before' => $before,
                        'stock_after'  => $actualStock,
                        'low_stock'    => $lowStock,
                    ],
                ],
            ];
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    private function failure(int $status, string $message, array $errors = []): array
    {
        return [
            'ok'      => false,
            'status'  => $status,
            'message' => $message,
            'errors'  => $errors,
        ];
    }

    private function scalarInput(mixed $value): mixed
    {
        return is_scalar($value) ? $value : '';
    }

    private function positiveInt(mixed $value): ?int
    {
        $number = $this->nonNegativeInt($value);

        return $number !== null && $number > 0 ? $number : null;
    }

    private function nonNegativeInt(mixed $value): ?int
    {
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            return null;
        }

        $normalized = ltrim((string) $value, '0');
        if ($normalized === '') {
            return 0;
        }
        if (strlen($normalized) > 10) {
            return null;
        }

        $number = (int) $normalized;

        return $number >= 0 && $number <= ItemModel::MAX_STOCK ? $number : null;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    private function isWithinReasonableDateRange(string $date): bool
    {
        $maxDate = date('Y-m-d', strtotime('+1 day'));

        return $date >= '2000-01-01' && $date <= $maxDate;
    }
}
