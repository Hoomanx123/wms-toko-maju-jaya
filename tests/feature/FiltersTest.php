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
        ['get', 'me'], ['post', 'profile'], ['post', 'profile/password'],
        ['get', 'profile/avatar'], ['post', 'profile/avatar'], ['delete', 'profile/avatar'],
        ['get', 'categories/options'], ['get', 'suppliers/options'],
        ['get', 'items'], ['get', 'items/1'], ['get', 'items/1/history'],
        ['get', 'items/low-stock'], ['get', 'items/expiring'], ['get', 'items/summary'],
        ['get', 'transactions'], ['get', 'transactions/trend'],
        ['get', 'transactions/items'], ['post', 'transactions'],
    ];

    /** Rute khusus Admin. */
    private const ADMIN_ONLY = [
        ['get', 'categories'], ['get', 'categories/1'], ['post', 'categories'],
        ['post', 'categories/1/update'], ['post', 'categories/1/delete'],
        ['get', 'suppliers'], ['get', 'suppliers/1'], ['post', 'suppliers'],
        ['post', 'suppliers/1/update'], ['post', 'suppliers/1/delete'],
        ['get', 'users'], ['post', 'users'], ['get', 'users/1'],
        ['post', 'users/2/role'], ['post', 'users/2/reset-password'], ['post', 'users/2/delete'],
        ['get', 'items/export'], ['post', 'items'], ['post', 'items/1/update'], ['post', 'items/1/delete'],
        ['get', 'transactions/export'], ['post', 'transactions/opname'],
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
        $this->withSession(['user_id' => 2, 'role' => 'admin', 'session_version' => 1])->get('users')->assertStatus(403);
    }

    public function testRoleDibacaUlangDariDatabaseSetiapRequest(): void
    {
        // session lama bilang staff, database bilang admin (baru dipromosikan)
        $this->withSession(['user_id' => 1, 'role' => 'staff', 'session_version' => 1])->get('users')->assertStatus(200);

        // Admin diturunkan menjadi staff: akses langsung hilang tanpa login ulang
        $this->db->table('users')->where('id', 1)->update(['role' => 'staff']);
        $this->withSession(['user_id' => 1, 'role' => 'admin', 'session_version' => 1])->get('users')->assertStatus(403);
    }

    public function testSesiTanpaSessionVersionDitolak(): void
    {
        $this->withSession(['user_id' => 1, 'role' => 'admin'])->get('items')->assertStatus(401);
    }

    public function testAkunYangSudahDihapusTidakBisaMemakaiSessionLama(): void
    {
        $this->withSession(['user_id' => 999, 'role' => 'admin', 'session_version' => 1])->get('items')->assertStatus(401);
    }

    public function testNilaiUserIdAneh(): void
    {
        foreach ([0, -1, 'abc', '1; DROP TABLE users', '', null] as $bad) {
            $this->withSession(['user_id' => $bad, 'role' => 'admin'])->get('items')->assertStatus(401);
        }
    }

    public function testResponsMemuatHeaderKeamanan(): void
    {
        $result   = $this->get('login');
        $response = $result->response();

        $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        $this->assertSame('same-origin', $response->getHeaderLine('Referrer-Policy'));
        $this->assertSame('noopen', $response->getHeaderLine('X-Download-Options'));
        $this->assertSame('none', $response->getHeaderLine('X-Permitted-Cross-Domain-Policies'));
        $this->assertTrue($response->getCSP()->enabled());

        $response->getCSP()->finalize($response);
        $cspHeader = $response->getHeaderLine('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $cspHeader);
        $this->assertStringContainsString("object-src 'none'", $cspHeader);
        $this->assertStringContainsString("frame-ancestors 'none'", $cspHeader);
    }

    public function testPenolakan403TercatatDiSecurityAuditLogs(): void
    {
        $this->asStaff()->get('users')->assertStatus(403);

        $log = $this->db->table('security_audit_logs')
            ->where('action', 'auth.access.denied')
            ->where('actor_user_id', 2)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $this->assertNotNull($log);
        $this->assertSame('route', $log['target_type']);
        $this->assertStringContainsString('users', (string) $log['target_id']);
    }
}
