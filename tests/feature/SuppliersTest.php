<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

/** Tes CRUD Supplier (Backend 1). Data awal: 3 supplier, semuanya dipakai barang. */
class SuppliersTest extends GudangFeatureTestCase
{
    private function newSupplier(array $override = []): array
    {
        return array_merge(['name' => 'CV Maju Terus', 'phone' => '0812-3456-7890', 'address' => 'Jl. Baru No. 1'], $override);
    }

    public function testDaftarSupplierBerisiJumlahBarang(): void
    {
        $data = $this->json($this->asAdmin()->get('suppliers'))['data'];

        $this->assertSame(3, $data['pagination']['total']);
        $byName = array_column($data['items'], 'item_count', 'name');
        $this->assertSame(2, (int) $byName['CV Sumber Pangan']);
    }

    public function testCariBerdasarkanNamaDanTelepon(): void
    {
        $this->assertCount(1, $this->json($this->asAdmin()->get('suppliers?q=tirta'))['data']['items']);
        $this->assertCount(1, $this->json($this->asAdmin()->get('suppliers?q=081200000003'))['data']['items']);
    }

    public function testOptionsUntukStaff(): void
    {
        $rows = $this->json($this->asStaff()->get('suppliers/options'))['data'];

        $this->assertCount(3, $rows);
        $this->assertSame(['id', 'name'], array_keys($rows[0]));
    }

    public function testTambahSupplier(): void
    {
        $result = $this->asAdmin()->post('suppliers', $this->newSupplier());

        $result->assertStatus(201);
        $this->assertSame('CV Maju Terus', $this->json($result)['data']['supplier']['name']);
    }

    public function testTeleponDanAlamatBolehKosongDanMenjadiNull(): void
    {
        $this->asAdmin()->post('suppliers', ['name' => 'Tanpa Kontak', 'phone' => '', 'address' => ''])->assertStatus(201);

        $row = $this->db->table('suppliers')->where('name', 'Tanpa Kontak')->get()->getRowArray();
        $this->assertNull($row['phone']);
        $this->assertNull($row['address']);
    }

    public function testNamaSupplierBolehSamaKarenaProposalTidakMenetapkanUnik(): void
    {
        $this->asAdmin()->post('suppliers', $this->newSupplier(['name' => 'PT Tirta Segar']))->assertStatus(201);
    }

    /** @dataProvider invalidSuppliers */
    public function testTambahValidasiGagal(array $override, string $errorField): void
    {
        $result = $this->asAdmin()->post('suppliers', $this->newSupplier($override));

        $result->assertStatus(422);
        $this->assertArrayHasKey($errorField, $this->json($result)['errors']);
    }

    public static function invalidSuppliers(): array
    {
        return [
            'nama kosong'          => [['name' => ''], 'name'],
            'nama 101 karakter'    => [['name' => str_repeat('a', 101)], 'name'],
            'telepon 21 karakter'  => [['phone' => str_repeat('1', 21)], 'phone'],
            'telepon berisi huruf' => [['phone' => '0812-abc'], 'phone'],
            'telepon berisi skrip' => [['phone' => '<script>1</script>'], 'phone'],
            'alamat 256 karakter'  => [['address' => str_repeat('a', 256)], 'address'],
        ];
    }

    public function testUbahSupplier(): void
    {
        $result = $this->asAdmin()->post('suppliers/1/update', $this->newSupplier(['name' => 'CV Sumber Pangan Baru']));

        $result->assertStatus(200);
        $this->assertSame('CV Sumber Pangan Baru', $this->json($result)['data']['supplier']['name']);
    }

    public function testUbahDanHapusTidakDitemukan(): void
    {
        $this->asAdmin()->post('suppliers/9999/update', $this->newSupplier())->assertStatus(404);
        $this->asAdmin()->post('suppliers/9999/delete')->assertStatus(404);
    }

    public function testHapusSupplierYangDipakaiBarangDitolak409(): void
    {
        $this->asAdmin()->post('suppliers/1/delete')->assertStatus(409);

        $this->assertNotNull($this->db->table('suppliers')->where('id', 1)->get()->getRowArray());
    }

    public function testHapusSupplierBaruYangBelumDipakai(): void
    {
        $id = $this->json($this->asAdmin()->post('suppliers', $this->newSupplier()))['data']['supplier']['id'];

        $this->asAdmin()->post("suppliers/{$id}/delete")->assertStatus(200);
        $this->assertNull($this->db->table('suppliers')->where('id', $id)->get()->getRowArray());
    }

    public function testStaffDitolak(): void
    {
        $this->asStaff()->get('suppliers')->assertStatus(403);
        $this->asStaff()->post('suppliers', $this->newSupplier())->assertStatus(403);
        $this->asStaff()->post('suppliers/1/delete')->assertStatus(403);
    }
}
