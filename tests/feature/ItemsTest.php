<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

final class ItemsTest extends GudangFeatureTestCase
{
    public function testStaffDapatMencariBarangBesertaNamaRelasi(): void
    {
        $result = $this->asStaff()->get('items', ['q' => 'BRG-002']);
        $result->assertStatus(200);

        $data = $this->json($result)['data'];
        $this->assertCount(1, $data['items']);
        $this->assertSame('BRG-002', $data['items'][0]['code']);
        $this->assertNotEmpty($data['items'][0]['category_name']);
        $this->assertNotEmpty($data['items'][0]['supplier_name']);
        $this->assertSame(10, $data['pagination']['per_page']);
    }

    public function testAdminDapatMenambahBarangDanStokTidakBerubahSaatDiedit(): void
    {
        $categoryId = (int) $this->db->table('categories')->select('id')->get()->getRowArray()['id'];
        $supplierId = (int) $this->db->table('suppliers')->select('id')->get()->getRowArray()['id'];

        $created = $this->asAdmin()->post('items', [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'code'           => 'brg-test-100',
            'name'           => 'Barang Tes',
            'unit'           => 'pcs',
            'min_stock'      => 2,
            'purchase_price' => '12500.50',
            'selling_price'  => '15000.00',
        ]);
        $created->assertStatus(201);

        $item = $this->json($created)['data']['item'];
        $this->assertSame('BRG-TEST-100', $item['code']);
        $this->assertSame(0, (int) $item['stock']);

        $updated = $this->asAdmin()->post('items/' . $item['id'] . '/update', [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'code'           => 'BRG-TEST-100',
            'name'           => 'Barang Tes Diubah',
            'unit'           => 'pcs',
            'stock'          => 999,
            'min_stock'      => 3,
            'purchase_price' => '12500.50',
            'selling_price'  => '15000.00',
        ]);
        $updated->assertStatus(200);

        $this->assertSame(0, (int) $this->json($updated)['data']['item']['stock']);
    }

    public function testBarangYangSudahMemilikiTransaksiTidakBisaDihapus(): void
    {
        $item = $this->db->table('items')->where('code', 'BRG-001')->get()->getRowArray();

        $this->asStaff()->post('transactions', [
            'item_id'  => $item['id'],
            'type'     => 'in',
            'quantity' => 1,
        ])->assertStatus(201);

        $this->asAdmin()->post('items/' . $item['id'] . '/delete')->assertStatus(409);
        $this->assertNotNull(
            $this->db->table('items')->where('id', $item['id'])->get()->getRowArray()
        );
    }
}
