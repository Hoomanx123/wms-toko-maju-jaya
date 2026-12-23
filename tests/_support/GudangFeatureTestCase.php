<?php

namespace Tests\Support;

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

abstract class GudangFeatureTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $DBGroup = 'tests';
    protected $namespace = 'App';
    protected $seed = DatabaseSeeder::class;
    protected $refresh = true;
    protected string $testStaffPassword = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDatabase();

        $configuredStaffPassword = env('seed.staffPassword');
        $this->testStaffPassword = is_string($configuredStaffPassword) && $configuredStaffPassword !== ''
            ? $configuredStaffPassword
            : 'StaffTmp-' . bin2hex(random_bytes(6));

        // Jika UserSeeder melewati staff demo karena seed.staffPassword kosong di .env,
        // buat akun staff khusus hanya pada DB SQLite :memory: milik PHPUnit.
        if ($this->db->table('users')->where('id', 2)->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('users')->insert([
                'id'              => 2,
                'name'            => 'Staff Gudang',
                'email'           => 'staff@majujaya.test',
                'role'            => 'staff',
                'session_version' => 1,
                'password'        => password_hash($this->testStaffPassword, PASSWORD_DEFAULT),
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
    }

    protected function tearDown(): void
    {
        $this->tearDownDatabase();
        parent::tearDown();
    }

    protected function asAdmin(): static
    {
        return $this->withSession(['user_id' => 1, 'role' => 'admin', 'session_version' => 1]);
    }

    protected function asStaff(): static
    {
        return $this->withSession(['user_id' => 2, 'role' => 'staff', 'session_version' => 1]);
    }

    protected function itemByCode(string $code): array
    {
        $item = $this->db->table('items')->where('code', $code)->get()->getRowArray();

        $this->assertNotNull($item, "Barang {$code} tidak ditemukan.");

        return $item;
    }

    protected function json(TestResponse $response): array
    {
        return json_decode($response->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
