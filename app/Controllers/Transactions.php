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

        return $this->success($this->transactions->history([
            'item_id'   => $this->request->getGet('item_id'),
            'type'      => $this->request->getGet('type'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to'   => $this->request->getGet('date_to'),
            'page'      => $this->request->getGet('page'),
        ]));
    }

    public function itemOptions(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        return $this->success($this->items->options());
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
