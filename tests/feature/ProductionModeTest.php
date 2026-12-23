<?php

namespace Tests\Feature;

use App\Models\CategoryModel;
use Tests\Support\GudangFeatureTestCase;

/**
 * Perilaku saat DBDebug=false (production): kegagalan database TIDAK melempar exception,
 * melainkan mengembalikan false. Kode yang hanya memakai try/catch akan salah melapor sukses.
 */
class ProductionModeTest extends GudangFeatureTestCase
{
    protected function tearDown(): void
    {
        $this->setDbDebug(true);
        parent::tearDown();
    }

    /** DBDebug bersifat protected dan tidak punya setter; Reflection cukup untuk tes. */
    private function setDbDebug(bool $value): void
    {
        $property = new \ReflectionProperty(\CodeIgniter\Database\BaseConnection::class, 'DBDebug');
        $property->setAccessible(true);
        $property->setValue($this->db, $value);
    }

    public function testHapusYangMelanggarFkMengembalikanFalseBukanException(): void
    {
        $this->setDbDebug(false);

        $result = model(CategoryModel::class)->delete(1);   // kategori 1 dipakai barang

        $this->assertFalse($result);
        $this->assertNotNull($this->db->table('categories')->where('id', 1)->get()->getRowArray());
    }

    public function testPenolakanHapusDataYangDipakaiTetapBekerjaSaatDbDebugMati(): void
    {
        $this->setDbDebug(false);

        $this->asAdmin()->post('categories/1/delete')->assertStatus(409);
        $this->asAdmin()->post('suppliers/1/delete')->assertStatus(409);
    }

    public function testRegisterEmailDuplikatSaatDbDebugMatiTetapMemberiPesanEmail(): void
    {
        $this->setDbDebug(false);
        $_SERVER['auth.allowRegistration'] = 'true';

        try {
            $result = $this->post('register', [
                'name' => 'Duplikat', 'email' => 'admin@majujaya.test', 'password' => 'rahasia123',
            ]);
        } finally {
            unset($_SERVER['auth.allowRegistration']);
        }

        $result->assertStatus(422);
        $this->assertArrayHasKey('email', $this->json($result)['errors']);
    }
}
