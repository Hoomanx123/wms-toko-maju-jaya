<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

/**
 * Tes lapisan keamanan: filter `auth` dan `role` pada seluruh rute,
 * termasuk rute Backend 2 yang dikunci ulang oleh Backend 1.
 */
class FiltersTest extends GudangFeatureTestCase
{
    /** Rute yang butuh login (Admin dan Staff boleh). */
    private const LOGIN_ONLY = [
        ['get', 'me'], ['get', 'categories/options'], ['get', 'suppliers/options'],
        ['get', 'items'], ['get', 'items/1'], ['get', 'items/low-stock'], ['get', 'items/summary'],
        ['get', 'transactions'], ['get', 'transactions/items'], ['post', 'transactions'],
    ];

    /** Rute khusus Admin. */
    private const ADMIN_ONLY = [
        ['get', 'categories'], ['get', 'categories/1'], ['post', 'categories'],
        ['post', 'categories/1/update'], ['post', 'categories/1/delete'],
        ['get', 'suppliers'], ['get', 'suppliers/1'], ['post', 'suppliers'],
        ['post', 'suppliers/1/update'], ['post', 'suppliers/1/delete'],
        ['get', 'users'], ['get', 'users/1'], ['post', 'users/2/role'], ['post', 'users/2/delete'],
        ['post', 'items'], ['post', 'items/1/update'], ['post', 'items/1/delete'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
    }

    public function testSemuaRuteTerlindungiMenolakTamuDengan401(): void
    {
        foreach (array_merge(self::LOGIN_ONLY, self::ADMIN_ONLY) as [$method, $path]) {
            $result = $this->{$method}($path);
            $this->assertSame(401, $result->response()->getStatusCode(), strtoupper($method) . " {$path} harus 401 untuk tamu");
            $this->assertSame('error', $this->json($result)['status']);
        }
    }

    public function testRuteKhususAdminMenolakStaffDengan403(): void
    {
        foreach (self::ADMIN_ONLY as [$method, $path]) {
            $result = $this->asStaff()->{$method}($path);
            $this->assertSame(403, $result->response()->getStatusCode(), strtoupper($method) . " {$path} harus 403 untuk staff");
        }
    }

    public function testRuteLoginSajaDapatDiaksesStaff(): void
    {
        foreach ([['get', 'me'], ['get', 'categories/options'], ['get', 'suppliers/options'], ['get', 'items'], ['get', 'items/summary']] as [$method, $path]) {
            $this->assertSame(200, $this->asStaff()->{$method}($path)->response()->getStatusCode(), "{$path} harus 200 untuk staff");
        }
    }

    public function testRuteKhususAdminDapatDiaksesAdmin(): void
    {
        foreach (['categories', 'suppliers', 'users'] as $path) {
            $this->assertSame(200, $this->asAdmin()->get($path)->response()->getStatusCode(), "{$path} harus 200 untuk admin");
        }
    }

    public function testSessionPalsuDenganRoleAdminTapiDatabaseStaffTetapDitolak(): void
    {
        // user 2 adalah staff di database; session dipalsukan role admin
        $this->withSession(['user_id' => 2, 'role' => 'admin'])->get('users')->assertStatus(403);
    }

    public function testRoleDibacaUlangDariDatabaseSetiapRequest(): void
    {
        // session lama bilang staff, database bilang admin (baru dipromosikan)
        $this->withSession(['user_id' => 1, 'role' => 'staff'])->get('users')->assertStatus(200);

        // Admin diturunkan menjadi staff: akses langsung hilang tanpa login ulang
        $this->db->table('users')->where('id', 1)->update(['role' => 'staff']);
        $this->withSession(['user_id' => 1, 'role' => 'admin'])->get('users')->assertStatus(403);
    }

    public function testAkunYangSudahDihapusTidakBisaMemakaiSessionLama(): void
    {
        $this->withSession(['user_id' => 999, 'role' => 'admin'])->get('items')->assertStatus(401);
    }

    public function testNilaiUserIdAneh(): void
    {
        foreach ([0, -1, 'abc', '1; DROP TABLE users', '', null] as $bad) {
            $this->withSession(['user_id' => $bad, 'role' => 'admin'])->get('items')->assertStatus(401);
        }
    }

    public function testResponsMemuatHeaderKeamanan(): void
    {
        $result = $this->get('csrf');

        $this->assertNotEmpty($result->response()->getHeaderLine('X-Content-Type-Options'));
    }
}
