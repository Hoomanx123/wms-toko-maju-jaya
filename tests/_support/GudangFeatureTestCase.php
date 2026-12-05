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

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDatabase();
    }

    protected function tearDown(): void
    {
        $this->tearDownDatabase();
        parent::tearDown();
    }

    protected function asAdmin(): static
    {
        return $this->withSession(['user_id' => 1, 'role' => 'admin']);
    }

    protected function asStaff(): static
    {
        return $this->withSession(['user_id' => 2, 'role' => 'staff']);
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
