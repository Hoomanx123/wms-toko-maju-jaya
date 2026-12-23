<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

/** Tes CRUD Kategori (Backend 1). Data awal: 5 kategori, kategori 3 (Makanan Ringan) belum dipakai barang. */
class CategoriesTest extends GudangFeatureTestCase
{
    public function testDaftarKategoriBerisiJumlahBarangDanPaginasi(): void
    {
        $result = $this->asAdmin()->get('categories');

        $result->assertStatus(200);
        $data = $this->json($result)['data'];
        $this->assertCount(5, $data['items']);
        $this->assertSame(5, $data['pagination']['total']);
        $byName = array_column($data['items'], 'item_count', 'name');
        $this->assertSame(2, (int) $byName['Sembako']);
        $this->assertSame(0, (int) $byName['Makanan Ringan']);
    }

    public function testDaftarKategoriCariDanKarakterWildcardDianggapTeks(): void
    {
        $data = $this->json($this->asAdmin()->get('categories?q=minum'))['data'];
        $this->assertCount(1, $data['items']);
        $this->assertSame('Minuman', $data['items'][0]['name']);

        $this->assertCount(0, $this->json($this->asAdmin()->get('categories?q=%25'))['data']['items']);
        $this->assertCount(0, $this->json($this->asAdmin()->get('categories?q=_'))['data']['items']);
    }

    public function testPaginasiMengabaikanNomorHalamanAneh(): void
    {
        foreach (['abc', '-1', '0', '1;DROP'] as $page) {
            $this->assertSame(1, $this->json($this->asAdmin()->get('categories?page=' . urlencode($page)))['data']['pagination']['page']);
        }
    }

    public function testOptionsDapatDiaksesStaffDanHanyaBerisiIdDanNama(): void
    {
        $result = $this->asStaff()->get('categories/options');

        $result->assertStatus(200);
        $rows = $this->json($result)['data'];
        $this->assertCount(5, $rows);
        $this->assertSame(['id', 'name'], array_keys($rows[0]));
    }

    public function testDetailDanTidakDitemukan(): void
    {
        $this->assertSame('Sembako', $this->json($this->asAdmin()->get('categories/1'))['data']['category']['name']);
        $this->asAdmin()->get('categories/9999')->assertStatus(404);
    }

    public function testTambahKategori(): void
    {
        $result = $this->asAdmin()->post('categories', ['name' => '  Frozen Food ', 'description' => 'Nugget, sosis']);

        $result->assertStatus(201);
        $data = $this->json($result)['data']['category'];
        $this->assertSame('Frozen Food', $data['name']);
        $this->assertSame(0, (int) $data['item_count']);
        $this->assertNotNull($this->db->table('categories')->where('name', 'Frozen Food')->get()->getRowArray());
    }

    public function testKeteranganKosongDisimpanSebagaiNull(): void
    {
        $this->asAdmin()->post('categories', ['name' => 'Tanpa Keterangan', 'description' => ''])->assertStatus(201);

        $row = $this->db->table('categories')->where('name', 'Tanpa Keterangan')->get()->getRowArray();
        $this->assertNull($row['description']);
    }

    public function testTambahViaJson(): void
    {
        $this->asAdmin()->withBodyFormat('json')->post('categories', ['name' => 'Via Json'])->assertStatus(201);
    }

    /** @dataProvider invalidCategories */
    public function testTambahValidasiGagal(array $payload, string $errorField): void
    {
        $result = $this->asAdmin()->post('categories', $payload);

        $result->assertStatus(422);
        $this->assertArrayHasKey($errorField, $this->json($result)['errors']);
    }

    public static function invalidCategories(): array
    {
        return [
            'nama kosong'            => [['name' => ''], 'name'],
            'nama hanya spasi'       => [['name' => '   '], 'name'],
            'tanpa field nama'       => [['description' => 'x'], 'name'],
            'nama 101 karakter'      => [['name' => str_repeat('a', 101)], 'name'],
            'nama sudah dipakai'     => [['name' => 'Sembako'], 'name'],
            'nama berbentuk array'   => [['name' => ['a']], 'name'],
            'keterangan 256 karakter' => [['name' => 'Baru', 'description' => str_repeat('d', 256)], 'description'],
        ];
    }

    public function testUbahKategori(): void
    {
        $result = $this->asAdmin()->post('categories/3/update', ['name' => 'Snack', 'description' => 'Camilan']);

        $result->assertStatus(200);
        $this->assertSame('Snack', $this->json($result)['data']['category']['name']);
    }

    public function testUbahDenganNamaSendiriBoleh(): void
    {
        $this->asAdmin()->post('categories/1/update', ['name' => 'Sembako', 'description' => 'baru'])->assertStatus(200);
    }

    public function testUbahDenganNamaMilikKategoriLainDitolak(): void
    {
        $result = $this->asAdmin()->post('categories/3/update', ['name' => 'Sembako']);

        $result->assertStatus(422);
        $this->assertArrayHasKey('name', $this->json($result)['errors']);
    }

    public function testUbahTidakDitemukan(): void
    {
        $this->asAdmin()->post('categories/9999/update', ['name' => 'X'])->assertStatus(404);
    }

    public function testHapusKategoriYangTidakDipakai(): void
    {
        $this->asAdmin()->post('categories/3/delete')->assertStatus(200);

        $this->assertNull($this->db->table('categories')->where('id', 3)->get()->getRowArray());
    }

    public function testHapusKategoriYangMasihDipakaiBarangDitolak409(): void
    {
        $result = $this->asAdmin()->post('categories/1/delete');

        $result->assertStatus(409);
        $this->assertNotNull($this->db->table('categories')->where('id', 1)->get()->getRowArray());
    }

    public function testHapusTidakDitemukan(): void
    {
        $this->asAdmin()->post('categories/9999/delete')->assertStatus(404);
    }

    public function testStaffTidakBolehMengubahData(): void
    {
        $this->asStaff()->post('categories', ['name' => 'Coba'])->assertStatus(403);
        $this->asStaff()->post('categories/3/update', ['name' => 'Coba'])->assertStatus(403);
        $this->asStaff()->post('categories/3/delete')->assertStatus(403);
        $this->assertNull($this->db->table('categories')->where('name', 'Coba')->get()->getRowArray());
    }

    public function testInjeksiSqlDiPencarianTidakMerusakTabel(): void
    {
        $this->asAdmin()->get('categories?q=' . urlencode("'; DROP TABLE categories; --"))->assertStatus(200);

        $this->assertSame(5, $this->db->table('categories')->countAllResults());
    }
}
