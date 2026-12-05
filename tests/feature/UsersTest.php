<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

/** Tes Kelola Pengguna dan Role (Backend 1). Data awal: admin id 1, staff id 2. */
class UsersTest extends GudangFeatureTestCase
{
    public function testDaftarPenggunaTanpaPassword(): void
    {
        $result = $this->asAdmin()->get('users');

        $result->assertStatus(200);
        $data = $this->json($result)['data'];
        $this->assertSame(2, $data['pagination']['total']);
        foreach ($data['items'] as $user) {
            $this->assertArrayNotHasKey('password', $user);
        }
        $this->assertStringNotContainsString('$2y$', $result->getJSON());
    }

    public function testFilterRoleDanCari(): void
    {
        $this->assertCount(1, $this->json($this->asAdmin()->get('users?role=staff'))['data']['items']);
        $this->assertCount(1, $this->json($this->asAdmin()->get('users?q=staff'))['data']['items']);
        $this->assertCount(2, $this->json($this->asAdmin()->get('users?role=hacker'))['data']['items'], 'role tidak dikenal diabaikan');
    }

    public function testDetailPengguna(): void
    {
        $result = $this->asAdmin()->get('users/2');

        $this->assertSame('staff@majujaya.test', $this->json($result)['data']['email']);
        $this->assertArrayNotHasKey('password', $this->json($result)['data']);
        $this->asAdmin()->get('users/9999')->assertStatus(404);
    }

    public function testAdminMengubahRoleStaffMenjadiAdmin(): void
    {
        $result = $this->asAdmin()->post('users/2/role', ['role' => 'admin']);

        $result->assertStatus(200);
        $this->assertSame('admin', $this->json($result)['data']['role']);
        $this->assertSame('admin', $this->db->table('users')->where('id', 2)->get()->getRowArray()['role']);
    }

    public function testRoleBaruBerlakuLangsungTanpaLoginUlang(): void
    {
        $this->asAdmin()->post('users/2/role', ['role' => 'admin'])->assertStatus(200);

        $this->withSession(['user_id' => 2, 'role' => 'staff'])->get('users')->assertStatus(200);
    }

    public function testRoleViaJson(): void
    {
        $this->asAdmin()->withBodyFormat('json')->post('users/2/role', ['role' => 'admin'])->assertStatus(200);
    }

    public function testAdminTidakBolehMengubahRoleSendiri(): void
    {
        $this->asAdmin()->post('users/1/role', ['role' => 'staff'])->assertStatus(403);

        $this->assertSame('admin', $this->db->table('users')->where('id', 1)->get()->getRowArray()['role']);
    }

    /** @dataProvider invalidRoles */
    public function testRoleTidakValidDitolak(mixed $role): void
    {
        $this->asAdmin()->post('users/2/role', ['role' => $role])->assertStatus(422);

        $this->assertSame('staff', $this->db->table('users')->where('id', 2)->get()->getRowArray()['role']);
    }

    public static function invalidRoles(): array
    {
        return [['superadmin'], [''], [['admin']], ['ADMIN'], ["admin' OR '1'='1"]];
    }

    public function testUbahRoleTidakDitemukan(): void
    {
        $this->asAdmin()->post('users/9999/role', ['role' => 'admin'])->assertStatus(404);
    }

    public function testUbahRoleTidakMenyentuhPassword(): void
    {
        $before = $this->db->table('users')->where('id', 2)->get()->getRowArray()['password'];

        $this->asAdmin()->post('users/2/role', ['role' => 'admin', 'password' => 'diretas123'])->assertStatus(200);

        $this->assertSame($before, $this->db->table('users')->where('id', 2)->get()->getRowArray()['password']);
    }

    public function testHapusPengguna(): void
    {
        $this->asAdmin()->post('users/2/delete')->assertStatus(200);

        $this->assertNull($this->db->table('users')->where('id', 2)->get()->getRowArray());
    }

    public function testAdminTidakBolehMenghapusDirinyaSendiri(): void
    {
        $this->asAdmin()->post('users/1/delete')->assertStatus(403);

        $this->assertNotNull($this->db->table('users')->where('id', 1)->get()->getRowArray());
    }

    public function testPenggunaYangSudahMencatatTransaksiTidakBolehDihapus(): void
    {
        $this->db->table('stock_transactions')->insert([
            'item_id' => 1, 'user_id' => 2, 'type' => 'in', 'quantity' => 5,
            'transaction_date' => '2026-12-01', 'created_at' => '2026-12-01 08:00:00',
        ]);

        $this->asAdmin()->post('users/2/delete')->assertStatus(409);
        $this->assertNotNull($this->db->table('users')->where('id', 2)->get()->getRowArray());
    }

    public function testHapusTidakDitemukan(): void
    {
        $this->asAdmin()->post('users/9999/delete')->assertStatus(404);
    }

    public function testStaffTidakBolehMengelolaPengguna(): void
    {
        $this->asStaff()->get('users')->assertStatus(403);
        $this->asStaff()->post('users/2/role', ['role' => 'admin'])->assertStatus(403);
        $this->asStaff()->post('users/1/delete')->assertStatus(403);
        $this->assertSame('staff', $this->db->table('users')->where('id', 2)->get()->getRowArray()['role']);
    }
}
