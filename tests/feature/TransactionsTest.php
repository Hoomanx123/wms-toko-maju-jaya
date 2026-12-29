<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

/**
 * @internal
 */
final class TransactionsTest extends GudangFeatureTestCase
{
    private function stockOf(string $code): int
    {
        return (int) $this->itemByCode($code)['stock'];
    }

    private function txCount(): int
    {
        return $this->db->table('stock_transactions')->countAllResults();
    }

    public function testGuestDitolak(): void
    {
        $this->get('transactions')->assertStatus(401);
        $this->get('transactions/items')->assertStatus(401);
        $this->post('transactions', ['item_id' => 1, 'type' => 'in', 'quantity' => 1])->assertStatus(401);
        $this->assertSame(0, $this->txCount());
    }

    public function testBarangMasukMenambahStokDanMencatatRiwayat(): void
    {
        $id = $this->itemByCode('BRG-002')['id']; // stok 3, min 8

        $result = $this->asStaff()->post('transactions', [
            'item_id' => $id, 'type' => 'in', 'quantity' => '10',
            'transaction_date' => '2026-11-29', 'notes' => 'Nota 001',
        ]);
        $result->assertStatus(201);
        $data = $this->json($result)['data'];

        $this->assertSame(3, $data['item']['stock_before']);
        $this->assertSame(13, $data['item']['stock_after']);
        $this->assertFalse($data['item']['low_stock']);
        $this->assertSame('Masuk', $data['transaction']['type_label']);
        $this->assertSame(13, $this->stockOf('BRG-002'));

        $row = $this->db->table('stock_transactions')->get()->getRowArray();
        $this->assertSame('in', $row['type']);
        $this->assertSame(10, (int) $row['quantity']);
        $this->assertSame('2026-11-29', $row['transaction_date']);
        $this->assertSame('Nota 001', $row['notes']);
        $this->assertSame(2, (int) $row['user_id']); // pencatat dari session (staff)
    }

    public function testBarangKeluarMengurangiStok(): void
    {
        $result = $this->asAdmin()->post('transactions', ['item_id' => $this->itemByCode('BRG-001')['id'], 'type' => 'out', 'quantity' => 15]);
        $result->assertStatus(201);

        $data = $this->json($result)['data'];
        $this->assertSame(25, $data['item']['stock_after']);
        $this->assertSame(25, $this->stockOf('BRG-001'));
        $this->assertSame(1, (int) $this->db->table('stock_transactions')->get()->getRowArray()['user_id']);
    }

    public function testBarangKeluarSamaDenganStokBolehLaluStokNolDanMenipis(): void
    {
        $id = $this->itemByCode('BRG-004')['id']; // stok 2

        $result = $this->asStaff()->post('transactions', ['item_id' => $id, 'type' => 'out', 'quantity' => 2]);
        $result->assertStatus(201);
        $body = $this->json($result);

        $this->assertSame(0, $body['data']['item']['stock_after']);
        $this->assertTrue($body['data']['item']['low_stock']);
        $this->assertStringContainsString('menipis', $body['message']);
        $this->assertSame(0, $this->stockOf('BRG-004'));
    }

    public function testBarangKeluarMelebihiStokDitolakTanpaPerubahanApaPun(): void
    {
        $id = $this->itemByCode('BRG-004')['id']; // stok 2

        $result = $this->asStaff()->post('transactions', ['item_id' => $id, 'type' => 'out', 'quantity' => 3]);
        $result->assertStatus(422);
        $errors = $this->json($result)['errors'];

        $this->assertArrayHasKey('quantity', $errors);
        $this->assertStringContainsString('Sisa stok', $errors['quantity']);
        $this->assertSame(2, $this->stockOf('BRG-004'));
        $this->assertSame(0, $this->txCount(), 'Transaksi gagal tidak boleh tercatat.');
    }

    public function testBarangMasukMelewatiBatasIntDitolak(): void
    {
        $this->db->table('items')->where('code', 'BRG-001')->update(['stock' => 2147483640]);
        $id = $this->itemByCode('BRG-001')['id'];

        $this->asAdmin()->post('transactions', ['item_id' => $id, 'type' => 'in', 'quantity' => 10])->assertStatus(422);
        $this->assertSame(2147483640, $this->stockOf('BRG-001'));

        $this->asAdmin()->post('transactions', ['item_id' => $id, 'type' => 'in', 'quantity' => 7])->assertStatus(201);
        $this->assertSame(2147483647, $this->stockOf('BRG-001'));
    }

    /**
     * @dataProvider provideTransaksiTidakValid
     */
    public function testTransaksiTidakValid(array $override, string $fieldError): void
    {
        $stockBefore = $this->stockOf('BRG-001');
        $payload     = array_merge(['item_id' => 1, 'type' => 'in', 'quantity' => 5, 'transaction_date' => '2026-12-01'], $override);

        $result = $this->asAdmin()->post('transactions', $payload);
        $result->assertStatus(422);
        $this->assertArrayHasKey($fieldError, $this->json($result)['errors']);

        $this->assertSame(0, $this->txCount());
        $this->assertSame($stockBefore, $this->stockOf('BRG-001'));
    }

    public static function provideTransaksiTidakValid(): iterable
    {
        yield 'jumlah nol'            => [['quantity' => 0], 'quantity'];
        yield 'jumlah negatif'        => [['quantity' => -4], 'quantity'];
        yield 'jumlah desimal'        => [['quantity' => '2.5'], 'quantity'];
        yield 'jumlah huruf'          => [['quantity' => 'banyak'], 'quantity'];
        yield 'jumlah kosong'         => [['quantity' => ''], 'quantity'];
        yield 'jumlah raksasa'        => [['quantity' => '99999999999999999999'], 'quantity'];
        yield 'jenis salah'           => [['type' => 'transfer'], 'type'];
        yield 'jenis kosong'          => [['type' => ''], 'type'];
        yield 'barang tidak ada'      => [['item_id' => 9999], 'item_id'];
        yield 'barang kosong'         => [['item_id' => ''], 'item_id'];
        yield 'barang bukan angka'    => [['item_id' => 'x'], 'item_id'];
        yield 'tanggal format salah'  => [['transaction_date' => '01-12-2026'], 'transaction_date'];
        yield 'tanggal tidak ada'     => [['transaction_date' => '2026-02-30'], 'transaction_date'];
        yield 'tanggal bukan tanggal' => [['transaction_date' => 'kemarin'], 'transaction_date'];
        yield 'catatan terlalu panjang' => [['notes' => str_repeat('c', 256)], 'notes'];
    }

    public function testTanggalKosongDiisiHariIniDanCatatanKosongMenjadiNull(): void
    {
        $result = $this->asStaff()->post('transactions', ['item_id' => 1, 'type' => 'in', 'quantity' => 1, 'transaction_date' => '', 'notes' => '   ']);
        $result->assertStatus(201);

        $row = $this->db->table('stock_transactions')->get()->getRowArray();
        $this->assertSame(date('Y-m-d'), $row['transaction_date']);
        $this->assertNull($row['notes']);
    }

    public function testSimpanViaJson(): void
    {
        $result = $this->asStaff()->withBodyFormat('json')->post('transactions', ['item_id' => 1, 'type' => 'out', 'quantity' => 4]);
        $result->assertStatus(201);
        $this->assertSame(36, $this->stockOf('BRG-001'));
    }

    public function testSessionDenganPenggunaTidakAdaDitolak(): void
    {
        $result = $this->withSession(['user_id' => 999, 'role' => 'staff'])
            ->post('transactions', ['item_id' => 1, 'type' => 'in', 'quantity' => 1]);

        // Sejak filter `auth` (Backend 1) membaca pengguna dari database, session milik akun
        // yang sudah tidak ada ditolak lebih awal dengan 401 (sebelumnya 422 dari StockService).
        $result->assertStatus(401);
        $this->assertSame(40, $this->stockOf('BRG-001'));
    }

    public function testBeberapaTransaksiBerurutanKonsisten(): void
    {
        $id = $this->itemByCode('BRG-006')['id']; // stok 30
        foreach ([['in', 20], ['out', 35], ['out', 15], ['in', 1]] as [$type, $qty]) {
            $this->asStaff()->post('transactions', ['item_id' => $id, 'type' => $type, 'quantity' => $qty])->assertStatus(201);
        }
        $this->assertSame(30 + 20 - 35 - 15 + 1, $this->stockOf('BRG-006')); // 1

        // stok tersisa 1, keluar 2 ditolak
        $this->asStaff()->post('transactions', ['item_id' => $id, 'type' => 'out', 'quantity' => 2])->assertStatus(422);
        $this->assertSame(1, $this->stockOf('BRG-006'));
        $this->assertSame(4, $this->txCount());
    }

    // ---------------- riwayat ----------------

    public function testRiwayatMutasiTerbaruDuluDenganNamaBarangDanPencatat(): void
    {
        $this->asStaff()->post('transactions', ['item_id' => 1, 'type' => 'in', 'quantity' => 1, 'transaction_date' => '2026-11-28'])->assertStatus(201);
        $this->asAdmin()->post('transactions', ['item_id' => 2, 'type' => 'in', 'quantity' => 2, 'transaction_date' => '2026-11-29', 'notes' => 'No. nota'])->assertStatus(201);
        $this->asStaff()->post('transactions', ['item_id' => 1, 'type' => 'out', 'quantity' => 3, 'transaction_date' => '2026-11-29'])->assertStatus(201);

        $data = $this->json($this->asStaff()->get('transactions'))['data'];

        $this->assertSame(3, $data['pagination']['total']);
        $rows = $data['transactions'];
        $this->assertSame(['out', 'in', 'in'], array_column($rows, 'type')); // tanggal sama: id terbesar dulu
        $this->assertSame('Keluar', $rows[0]['type_label']);
        $this->assertSame('Beras Premium 5kg', $rows[0]['item_name']);
        $this->assertSame('Staff Gudang', $rows[0]['user_name']);
        $this->assertSame('Pemilik Toko', $rows[1]['user_name']);
        $this->assertSame('No. nota', $rows[1]['notes']);
    }

    public function testRiwayatFilter(): void
    {
        $this->asStaff()->post('transactions', ['item_id' => 1, 'type' => 'in', 'quantity' => 1, 'transaction_date' => '2026-11-20'])->assertStatus(201);
        $this->asStaff()->post('transactions', ['item_id' => 1, 'type' => 'out', 'quantity' => 1, 'transaction_date' => '2026-11-25'])->assertStatus(201);
        $this->asStaff()->post('transactions', ['item_id' => 2, 'type' => 'in', 'quantity' => 1, 'transaction_date' => '2026-11-30'])->assertStatus(201);

        $count = fn (array $q): int => count($this->json($this->asStaff()->get('transactions', $q))['data']['transactions']);

        $this->assertSame(2, $count(['item_id' => 1]));
        $this->assertSame(2, $count(['type' => 'in']));
        $this->assertSame(1, $count(['type' => 'out']));
        $this->assertSame(2, $count(['date_from' => '2026-11-25']));
        $this->assertSame(2, $count(['date_to' => '2026-11-25']));
        $this->assertSame(1, $count(['date_from' => '2026-11-21', 'date_to' => '2026-11-26']));
        $this->assertSame(3, $count(['type' => 'bukan-jenis', 'date_from' => 'ngawur'])); // filter tidak valid diabaikan

        $inverted = $this->asStaff()->get('transactions', ['date_from' => '2026-11-30', 'date_to' => '2026-11-20']);
        $inverted->assertStatus(422);
        $this->assertArrayHasKey('date_from', $this->json($inverted)['errors']);
    }

    public function testRiwayatPaginasi(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->asStaff()->post('transactions', ['item_id' => 1, 'type' => 'in', 'quantity' => 1])->assertStatus(201);
        }
        $p1 = $this->json($this->asStaff()->get('transactions'))['data'];
        $p2 = $this->json($this->asStaff()->get('transactions', ['page' => 2]))['data'];

        $this->assertCount(10, $p1['transactions']);
        $this->assertCount(2, $p2['transactions']);
        $this->assertSame(12, $p2['pagination']['total']);
    }

    public function testPilihanBarangUntukDropdown(): void
    {
        $data = $this->json($this->asStaff()->get('transactions/items'))['data'];

        $this->assertCount(6, $data);
        $this->assertSame(['code', 'id', 'name', 'stock', 'unit'], $this->sorted(array_keys($data[0])));

        $filtered = $this->json($this->asStaff()->get('transactions/items', ['q' => 'BRG-002', 'limit' => 5]))['data'];
        $this->assertCount(1, $filtered);
        $this->assertSame('BRG-002', $filtered[0]['code']);
    }

    public function testStockOpnameMenyesuaikanStokDanMenyimpanSnapshot(): void
    {
        $item = $this->itemByCode('BRG-001'); // stok 40
        $id   = (int) $item['id'];

        // Staff ditolak melakukan stock opname (khusus Admin)
        $this->asStaff()->post('transactions/opname', [
            'item_id'      => $id,
            'actual_stock' => 34,
            'reason'       => 'Barang rusak / kadaluarsa',
        ])->assertStatus(403);

        $unchanged = $this->asAdmin()->post('transactions/opname', [
            'item_id'      => $id,
            'actual_stock' => 40,
            'reason'       => 'Hasil stock opname berkala',
        ]);
        $unchanged->assertStatus(422);

        $down = $this->asAdmin()->post('transactions/opname', [
            'item_id'          => $id,
            'actual_stock'     => 34,
            'reason'           => 'Barang rusak / kadaluarsa',
            'transaction_date' => '2026-12-10',
            'notes'            => 'Rak B1',
        ]);
        $down->assertStatus(201);
        $downData = $this->json($down)['data'];
        $this->assertSame(34, $this->stockOf('BRG-001'));
        $this->assertSame('out', $downData['transaction']['type']);
        $this->assertSame('opname', $downData['transaction']['movement_kind']);
        $this->assertSame('Opname (−)', $downData['transaction']['type_label']);
        $this->assertSame(6, (int) $downData['transaction']['quantity']);
        $this->assertSame(40, (int) $downData['transaction']['stock_before']);
        $this->assertSame(34, (int) $downData['transaction']['stock_after']);

        $up = $this->asAdmin()->post('transactions/opname', [
            'item_id'          => $id,
            'actual_stock'     => 37,
            'reason'           => 'Koreksi pencatatan sebelumnya',
            'transaction_date' => '2026-12-10',
        ]);
        $up->assertStatus(201);
        $upData = $this->json($up)['data'];
        $this->assertSame(37, $this->stockOf('BRG-001'));
        $this->assertSame('in', $upData['transaction']['type']);
        $this->assertSame('Opname (+)', $upData['transaction']['type_label']);
        $this->assertSame(3, (int) $upData['transaction']['quantity']);
        $this->assertSame(34, (int) $upData['transaction']['stock_before']);
        $this->assertSame(37, (int) $upData['transaction']['stock_after']);

        $audit = $this->db->table('security_audit_logs')
            ->where('action', 'stock.opname')
            ->where('target_id', (string) $id)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($audit);
        $meta = json_decode((string) $audit['metadata_json'], true);
        $this->assertSame(34, (int) $meta['stock_before']);
        $this->assertSame(37, (int) $meta['stock_after']);
        $this->assertSame(3, (int) $meta['quantity']);
    }

    public function testFilterJenisMutasiPencarianEksporCsvDanTren(): void
    {
        $today = date('Y-m-d');
        $this->asStaff()->post('transactions', [
            'item_id'          => 1,
            'type'             => 'in',
            'quantity'         => 5,
            'transaction_date' => $today,
            'notes'            => 'Nota Supplier XYZ',
        ])->assertStatus(201);

        $this->asAdmin()->post('transactions/opname', [
            'item_id'          => 1,
            'actual_stock'     => 43,
            'reason'           => 'Hasil stock opname berkala',
            'transaction_date' => $today,
        ])->assertStatus(201);

        $opnameOnly = $this->json($this->asStaff()->get('transactions', ['movement_kind' => 'opname']))['data']['transactions'];
        $this->assertCount(1, $opnameOnly);
        $this->assertSame('opname', $opnameOnly[0]['movement_kind']);

        $searchRes = $this->json($this->asStaff()->get('transactions', ['q' => 'Supplier XYZ']))['data']['transactions'];
        $this->assertCount(1, $searchRes);

        $trend = $this->json($this->asStaff()->get('transactions/trend', ['days' => 14]))['data']['days'];
        $this->assertCount(14, $trend);
        $last = $trend[13];
        $this->assertSame($today, $last['date']);
        $this->assertSame(5, (int) $last['in']);
        $this->assertSame(2, (int) $last['out']);

        // Staff ditolak export CSV (403); Admin diizinkan (200)
        $this->asStaff()->get('transactions/export')->assertStatus(403);

        $csvRes = $this->asAdmin()->get('transactions/export');
        $csvRes->assertStatus(200);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvRes->response()->getBody());
        $this->assertStringContainsString('Nota Supplier XYZ', $csvRes->response()->getBody());
    }

    public function testEksporCsvMenetralkanFormulaInjectionDanMempertahankanAngkaNegatif(): void
    {
        $today = date('Y-m-d');
        foreach (['=CMD|\' /C calc\'!A0', '+1+1', '@SUM(A1:A2)', '-5'] as $note) {
            $this->asStaff()->post('transactions', [
                'item_id'          => 1,
                'type'             => 'in',
                'quantity'         => 1,
                'transaction_date' => $today,
                'notes'            => $note,
            ])->assertStatus(201);
        }

        $csvRes = $this->asAdmin()->get('transactions/export');
        $csvRes->assertStatus(200);
        $body = (string) $csvRes->response()->getBody();
        $this->assertSame('nosniff', $csvRes->response()->getHeaderLine('X-Content-Type-Options'));

        $this->assertStringContainsString("'=CMD|", $body);
        $this->assertStringContainsString("'+1+1", $body);
        $this->assertStringContainsString("'@SUM(A1:A2)", $body);
        $this->assertStringContainsString(',-5', $body);
        $this->assertStringNotContainsString(",'-5", $body);
    }

    private function sorted(array $a): array
    {
        sort($a);

        return $a;
    }
}
