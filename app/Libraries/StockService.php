<?php

namespace App\Libraries;

use App\Models\ItemModel;
use App\Models\StockTransactionModel;
use CodeIgniter\Database\BaseConnection;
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
                'quantity'         => $quantity,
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
                        'type_label'       => $data['type'] === 'in' ? 'Masuk' : 'Keluar',
                        'quantity'         => $quantity,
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
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            return null;
        }

        $normalized = ltrim((string) $value, '0');
        if ($normalized === '' || strlen($normalized) > 10) {
            return null;
        }

        $number = (int) $normalized;

        return $number > 0 && $number <= ItemModel::MAX_STOCK ? $number : null;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }
}
