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
        $this->assertArrayNotHasKey('purchase_price', $data['items'][0]);
        $this->assertNotEmpty($data['items'][0]['category_name']);
        $this->assertNotEmpty($data['items'][0]['supplier_name']);
        $this->assertSame(10, $data['pagination']['per_page']);

        $staffDetail = $this->json($this->asStaff()->get('items/' . $data['items'][0]['id']))['data']['item'];
        $this->assertArrayNotHasKey('purchase_price', $staffDetail);

        $adminDetail = $this->json($this->asAdmin()->get('items/' . $data['items'][0]['id']))['data']['item'];
        $this->assertArrayHasKey('purchase_price', $adminDetail);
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

    public function testFilterStatusStokUrutanDanSummaryValuasi(): void
    {
        $this->asStaff()->post('transactions', [
            'item_id'  => 1,
            'type'     => 'in',
            'quantity' => 7,
        ])->assertStatus(201);
        $this->asStaff()->post('transactions', [
            'item_id'  => 1,
            'type'     => 'out',
            'quantity' => 2,
        ])->assertStatus(201);

        $staffSummary = $this->json($this->asStaff()->get('items/summary'))['data'];
        $this->assertArrayNotHasKey('total_inventory_value', $staffSummary);
        $this->assertArrayNotHasKey('total_potential_revenue', $staffSummary);
        $this->assertSame(7, (int) $staffSummary['today_in']);
        $this->assertSame(2, (int) $staffSummary['today_out']);
        $this->assertSame(2, (int) $staffSummary['today_transactions']);

        $summary = $this->json($this->asAdmin()->get('items/summary'))['data'];
        $this->assertArrayHasKey('total_inventory_value', $summary);
        $this->assertArrayHasKey('total_potential_revenue', $summary);
        $this->assertGreaterThan(0, $summary['total_inventory_value']);
        $this->assertGreaterThanOrEqual($summary['total_inventory_value'], $summary['total_potential_revenue']);

        $low = $this->json($this->asStaff()->get('items', ['stock_status' => 'low']))['data']['items'];
        $this->assertNotEmpty($low);
        foreach ($low as $row) {
            $this->assertLessThanOrEqual((int) $row['min_stock'], (int) $row['stock']);
        }

        $out = $this->json($this->asStaff()->get('items', ['stock_status' => 'out']))['data']['items'];
        foreach ($out as $row) {
            $this->assertSame(0, (int) $row['stock']);
        }

        $sortedAsc = $this->json($this->asStaff()->get('items', ['sort' => 'stock_asc']))['data']['items'];
        $stocks    = array_map(static fn (array $r): int => (int) $r['stock'], $sortedAsc);
        $expected  = $stocks;
        sort($expected);
        $this->assertSame($expected, $stocks);
    }

    public function testEksporCsvDanKartuStokAuditLogBarang(): void
    {
        $categoryId = (int) $this->db->table('categories')->select('id')->get()->getRowArray()['id'];
        $supplierId = (int) $this->db->table('suppliers')->select('id')->get()->getRowArray()['id'];

        $created = $this->asAdmin()->post('items', [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'code'           => 'BRG-AUD-1',
            'name'           => '=SUM(1,2) Barang',
            'unit'           => 'pcs',
            'stock'          => 5,
            'min_stock'      => 2,
            'purchase_price' => '10000',
            'selling_price'  => '12500',
        ]);
        $created->assertStatus(201);
        $itemId = (int) $this->json($created)['data']['item']['id'];

        $this->asAdmin()->post('items/' . $itemId . '/update', [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'code'           => 'BRG-AUD-1',
            'name'           => '=SUM(1,2) Barang',
            'unit'           => 'pcs',
            'min_stock'      => 4,
            'purchase_price' => '10000',
            'selling_price'  => '14000',
        ])->assertStatus(200);

        $this->asStaff()->post('transactions', [
            'item_id'  => $itemId,
            'type'     => 'in',
            'quantity' => 3,
            'notes'    => 'Restok audit',
        ])->assertStatus(201);

        $historyRes = $this->asStaff()->get('items/' . $itemId . '/history');
        $historyRes->assertStatus(200);
        $history = $this->json($historyRes)['data'];

        $this->assertSame(8, (int) $history['item']['stock']);
        $this->assertArrayNotHasKey('purchase_price', $history['item']);
        $this->assertCount(1, $history['transactions']);
        $this->assertSame(1, (int) $history['transactions_pagination']['total']);
        $this->assertCount(2, $history['audit_logs']);
        $this->assertSame('update', $history['audit_logs'][0]['action']);
        $this->assertArrayHasKey('selling_price', $history['audit_logs'][0]['changes']);
        $this->assertArrayHasKey('min_stock', $history['audit_logs'][0]['changes']);
        $this->assertArrayNotHasKey('purchase_price', $history['audit_logs'][0]['changes']);
        $this->assertArrayNotHasKey('purchase_price', $history['audit_logs'][1]['changes']);

        // Admin tetap melihat perubahan harga beli pada audit log
        $adminHistory = $this->json($this->asAdmin()->get('items/' . $itemId . '/history'))['data'];
        $this->assertArrayHasKey('purchase_price', $adminHistory['item']);
        $this->assertArrayHasKey('purchase_price', $adminHistory['audit_logs'][1]['changes']);

        // Edit ulang tanpa mengubah harga (format 14000 vs 14000.00) tidak boleh mencatat audit log palsu
        $this->asAdmin()->post('items/' . $itemId . '/update', [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'code'           => 'BRG-AUD-1',
            'name'           => '=SUM(1,2) Barang',
            'unit'           => 'pcs',
            'min_stock'      => 4,
            'purchase_price' => '10000.00',
            'selling_price'  => '14000.00',
        ])->assertStatus(200);
        $afterNoop = $this->json($this->asStaff()->get('items/' . $itemId . '/history'))['data'];
        $this->assertCount(2, $afterNoop['audit_logs']);

        // Perubahan harga beli saja disembunyikan sepenuhnya dari staff
        $this->asAdmin()->post('items/' . $itemId . '/update', [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'code'           => 'BRG-AUD-1',
            'name'           => '=SUM(1,2) Barang',
            'unit'           => 'pcs',
            'min_stock'      => 4,
            'purchase_price' => '11000.00',
            'selling_price'  => '14000.00',
        ])->assertStatus(200);
        $this->assertCount(3, $this->json($this->asAdmin()->get('items/' . $itemId . '/history'))['data']['audit_logs']);
        $this->assertCount(2, $this->json($this->asStaff()->get('items/' . $itemId . '/history'))['data']['audit_logs']);

        // Staff ditolak export CSV (403); Admin diizinkan (200)
        $this->asStaff()->get('items/export')->assertStatus(403);

        $csvRes = $this->asAdmin()->get('items/export');
        $csvRes->assertStatus(200);
        $body = $csvRes->response()->getBody();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString("'=SUM(1,2) Barang", $body);
    }
}
