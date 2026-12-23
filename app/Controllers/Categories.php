<?php

namespace App\Controllers;

use App\Models\CategoryModel;

/** CRUD Kategori Barang (Backend 1). Logika bersama ada di MasterDataController. */
class Categories extends MasterDataController
{
    public function __construct()
    {
        $this->model = new CategoryModel();
    }

    protected function label(): string
    {
        return 'Kategori';
    }

    protected function resourceKey(): string
    {
        return 'category';
    }
}
