<?php

namespace App\Controllers;

use App\Models\SupplierModel;

/** CRUD Supplier (Backend 1). Logika bersama ada di MasterDataController. */
class Suppliers extends MasterDataController
{
    public function __construct()
    {
        $this->model = new SupplierModel();
    }

    protected function label(): string
    {
        return 'Supplier';
    }

    protected function resourceKey(): string
    {
        return 'supplier';
    }
}
