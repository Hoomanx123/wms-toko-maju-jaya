<?php

namespace App\Controllers;

use App\Libraries\StockService;
use App\Models\ItemModel;
use App\Models\StockTransactionModel;
use CodeIgniter\HTTP\ResponseInterface;

class Transactions extends ApiController
{
    private ItemModel $items;

    private StockTransactionModel $transactions;

    private StockService $stockService;

    public function __construct()
    {
        $this->items        = new ItemModel();
        $this->transactions = new StockTransactionModel();
        $this->stockService = new StockService();
    }

    public function index(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $dateFrom = $this->request->getGet('date_from');
        $dateTo   = $this->request->getGet('date_to');
        if ($this->isInvertedDateRange($dateFrom, $dateTo)) {
            return $this->failure('Rentang tanggal tidak valid.', 422, [
                'date_from' => 'Tanggal mulai tidak boleh melebihi tanggal akhir.',
            ]);
        }

        return $this->success($this->transactions->history([
            'item_id'       => $this->request->getGet('item_id'),
            'type'          => $this->request->getGet('type'),
            'movement_kind' => $this->request->getGet('movement_kind'),
            'q'             => $this->request->getGet('q'),
            'date_from'     => $dateFrom,
            'date_to'       => $dateTo,
            'page'          => $this->request->getGet('page'),
            'per_page'      => $this->request->getGet('per_page'),
        ]));
    }

    public function export(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        if ($limited = $this->checkExportThrottle('transactions')) {
            return $limited;
        }

        $dateFrom = $this->request->getGet('date_from');
        $dateTo   = $this->request->getGet('date_to');
        if ($this->isInvertedDateRange($dateFrom, $dateTo)) {
            return $this->failure('Rentang tanggal tidak valid.', 422, [
                'date_from' => 'Tanggal mulai tidak boleh melebihi tanggal akhir.',
            ]);
        }

        if (is_string($dateFrom) && is_string($dateTo) && $this->isValidDate($dateFrom) && $this->isValidDate($dateTo)) {
            $days = (new \DateTimeImmutable($dateFrom))->diff(new \DateTimeImmutable($dateTo))->days;
            if ($days !== false && $days > 366) {
                return $this->failure('Rentang tanggal ekspor maksimal 366 hari.', 422, [
                    'date_from' => 'Persempit rentang tanggal ekspor menjadi maksimal 1 tahun.',
                ]);
            }
        }

        $rows = $this->transactions->exportAll([
            'item_id'       => $this->request->getGet('item_id'),
            'type'          => $this->request->getGet('type'),
            'movement_kind' => $this->request->getGet('movement_kind'),
            'q'             => $this->request->getGet('q'),
            'date_from'     => $dateFrom,
            'date_to'       => $dateTo,
        ], StockTransactionModel::MAX_EXPORT_ROWS + 1);

        if (count($rows) > StockTransactionModel::MAX_EXPORT_ROWS) {
            return $this->failure(
                'Data terlalu besar untuk diekspor sekaligus (maksimal ' . StockTransactionModel::MAX_EXPORT_ROWS . ' baris). Persempit rentang tanggal atau filter terlebih dahulu.',
                422
            );
        }

        $csvRows = array_map(static fn (array $row): array => [
            $row['transaction_date'] ?? '',
            $row['item_code'] ?? '',
            $row['item_name'] ?? '',
            $row['type_label'] ?? '',
            (int) ($row['quantity'] ?? 0),
            $row['unit'] ?? '',
            $row['stock_before'] ?? '',
            $row['stock_after'] ?? '',
            $row['user_name'] ?? '',
            $row['notes'] ?? '',
        ], $rows);

        return $this->csvResponse(
            'laporan-transaksi-stok-' . date('Ymd') . '.csv',
            ['Tanggal', 'Kode Barang', 'Nama Barang', 'Jenis', 'Jumlah', 'Satuan', 'Stok Sebelum', 'Stok Sesudah', 'Pencatat', 'Catatan'],
            $csvRows
        );
    }

    public function trend(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $daysParam = $this->request->getGet('days');
        $days      = is_scalar($daysParam) && ctype_digit((string) $daysParam) ? (int) $daysParam : 14;

        return $this->success(['days' => $this->transactions->dailyTrend($days)]);
    }

    public function opname(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $result = $this->stockService->opname($input, $this->currentUserId());

        if (! $result['ok']) {
            return $this->failure($result['message'], $result['status'], $result['errors']);
        }

        return $this->success($result['data'], $result['message'], $result['status']);
    }

    private function isInvertedDateRange(mixed $dateFrom, mixed $dateTo): bool
    {
        return is_string($dateFrom)
            && is_string($dateTo)
            && $this->isValidDate($dateFrom)
            && $this->isValidDate($dateTo)
            && $dateFrom > $dateTo;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = \DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    public function itemOptions(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $q     = $this->request->getGet('q');
        $limit = $this->request->getGet('limit');
        $cap   = is_scalar($limit) && ctype_digit((string) $limit) ? (int) $limit : null;

        return $this->success($this->items->options(is_string($q) ? $q : null, $cap));
    }

    public function store(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $result = $this->stockService->record($input, $this->currentUserId());

        if (! $result['ok']) {
            return $this->failure($result['message'], $result['status'], $result['errors']);
        }

        return $this->success($result['data'], $result['message'], $result['status']);
    }
}
