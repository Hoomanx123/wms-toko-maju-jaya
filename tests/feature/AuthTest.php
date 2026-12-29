<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

/** Tes Login, Register, Logout, dan profil (Backend 1). */
class AuthTest extends GudangFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Throttler bersifat shared service; bangun ulang dan kosongkan cache agar penghitung tidak bocor antar tes
        \Config\Services::resetSingle('throttler');
        cache()->clean();
        $_SERVER['auth.allowRegistration'] = 'true';
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        unset($_SERVER['auth.allowRegistration']);
        parent::tearDown();
    }

    private function password(): string
    {
        return (string) env('seed.adminPassword');
    }

    private function validRegistration(array $override = []): array
    {
        return array_merge([
            'name'             => 'Budi Santoso',
            'email'            => 'budi@majujaya.test',
            'password'         => 'rahasia123',
            'password_confirm' => 'rahasia123',
        ], $override);
    }

    // ---------------- Register ----------------

    public function testRegisterBerhasilSelaluRoleStaffDanPasswordDiHash(): void
    {
        $result = $this->post('register', $this->validRegistration());

        $result->assertStatus(201);
        $json = $this->json($result);
        $this->assertSame('staff', $json['data']['user']['role']);
        $this->assertArrayNotHasKey('password', $json['data']['user']);

        $row = $this->db->table('users')->where('email', 'budi@majujaya.test')->get()->getRowArray();
        $this->assertNotSame('rahasia123', $row['password']);
        $this->assertTrue(password_verify('rahasia123', $row['password']));
        $this->assertStringStartsWith('$2y$', $row['password']);
    }

    public function testRegisterMengabaikanRoleAdminDariInput(): void
    {
        $this->post('register', $this->validRegistration(['role' => 'admin']))->assertStatus(201);

        $row = $this->db->table('users')->where('email', 'budi@majujaya.test')->get()->getRowArray();
        $this->assertSame('staff', $row['role']);
    }

    public function testRegisterEmailDuplikatDitolakTermasukBedaHurufBesar(): void
    {
        $this->post('register', $this->validRegistration(['email' => 'ADMIN@majujaya.test']))->assertStatus(422);

        $json = $this->json($this->post('register', $this->validRegistration(['email' => 'admin@majujaya.test'])));
        $this->assertSame('error', $json['status']);
        $this->assertArrayHasKey('email', $json['errors']);
    }

    public function testRegisterEmailDisimpanHurufKecil(): void
    {
        $this->post('register', $this->validRegistration(['email' => 'Budi@MajuJaya.TEST']))->assertStatus(201);

        $this->assertNotNull($this->db->table('users')->where('email', 'budi@majujaya.test')->get()->getRowArray());
    }

    /** @dataProvider invalidRegistrations */
    public function testRegisterValidasiGagal(array $override, string $errorField): void
    {
        $result = $this->post('register', $this->validRegistration($override));

        $result->assertStatus(422);
        $this->assertArrayHasKey($errorField, $this->json($result)['errors']);
    }

    public static function invalidRegistrations(): array
    {
        return [
            'nama kosong'            => [['name' => ''], 'name'],
            'nama 2 karakter'        => [['name' => 'Bu'], 'name'],
            'nama 101 karakter'      => [['name' => str_repeat('a', 101)], 'name'],
            'email salah format'     => [['email' => 'bukan-email'], 'email'],
            'email kosong'           => [['email' => ''], 'email'],
            'password 7 karakter'    => [['password' => 'abc1234', 'password_confirm' => 'abc1234'], 'password'],
            'password umum lemah'    => [['password' => 'password123', 'password_confirm' => 'password123'], 'password'],
            'password 73 karakter'   => [['password' => str_repeat('a', 73), 'password_confirm' => str_repeat('a', 73)], 'password'],
            'password kosong'        => [['password' => '', 'password_confirm' => ''], 'password'],
            'konfirmasi tidak sama'  => [['password_confirm' => 'beda12345'], 'password_confirm'],
        ];
    }

    public function testRegisterTanpaKonfirmasiPasswordBoleh(): void
    {
        $data = $this->validRegistration();
        unset($data['password_confirm']);

        $this->post('register', $data)->assertStatus(201);
    }

    public function testRegisterViaJson(): void
    {
        $this->withBodyFormat('json')->post('register', $this->validRegistration())->assertStatus(201);
    }

    public function testRegisterInputBerbentukArrayDitolakBukanError500(): void
    {
        $this->post('register', ['name' => ['x'], 'email' => ['y'], 'password' => ['z']])->assertStatus(422);
    }

    public function testRegisterDapatDitutupLewatEnv(): void
    {
        $_SERVER['auth.allowRegistration'] = 'false';

        $this->post('register', $this->validRegistration())->assertStatus(403);
        $this->assertNull($this->db->table('users')->where('email', 'budi@majujaya.test')->get()->getRowArray());

        unset($_SERVER['auth.allowRegistration']);
        $this->post('register', $this->validRegistration())->assertStatus(403);
    }

    // ---------------- Login ----------------

    public function testLoginBerhasilMengisiSession(): void
    {
        $result = $this->post('login', ['email' => 'admin@majujaya.test', 'password' => $this->password()]);

        $result->assertStatus(200);
        $json = $this->json($result);
        $this->assertSame('admin', $json['data']['user']['role']);
        $this->assertArrayNotHasKey('password', $json['data']['user']);
        $this->assertSame(1, (int) $_SESSION['user_id']);
        $this->assertSame('admin', $_SESSION['role']);
    }

    public function testLoginEmailTidakPeduliHurufBesarDanSpasi(): void
    {
        $this->post('login', ['email' => '  ADMIN@MajuJaya.test ', 'password' => $this->password()])->assertStatus(200);
    }

    public function testLoginViaJson(): void
    {
        $this->withBodyFormat('json')
            ->post('login', ['email' => 'staff@majujaya.test', 'password' => $this->testStaffPassword])
            ->assertStatus(200);
        $this->assertSame('staff', $_SESSION['role']);
    }

    public function testLoginPasswordSalahDanEmailTidakAdaMemberiPesanSama(): void
    {
        $wrongPassword = $this->post('login', ['email' => 'admin@majujaya.test', 'password' => 'salah-banget']);
        $unknownEmail  = $this->post('login', ['email' => 'hantu@majujaya.test', 'password' => 'salah-banget']);

        $wrongPassword->assertStatus(401);
        $unknownEmail->assertStatus(401);
        $this->assertSame($this->json($wrongPassword)['message'], $this->json($unknownEmail)['message']);
        $this->assertArrayNotHasKey('user_id', $_SESSION);
    }

    public function testLoginValidasiInput(): void
    {
        $this->post('login', ['email' => '', 'password' => ''])->assertStatus(422);
        $this->post('login', ['email' => 'bukan-email', 'password' => 'x'])->assertStatus(422);
        $this->post('login', ['email' => ['a'], 'password' => ['b']])->assertStatus(422);
    }

    public function testLoginDibatasiSetelahLimaPercobaanGagal(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('login', ['email' => 'admin@majujaya.test', 'password' => 'salah' . $i])->assertStatus(401);
        }

        // Percobaan ke-6 diblokir, bahkan dengan password yang benar
        $blocked = $this->post('login', ['email' => 'admin@majujaya.test', 'password' => $this->password()]);
        $blocked->assertStatus(429);
        $this->assertNotEmpty($blocked->response()->getHeaderLine('Retry-After'));
        $this->assertArrayNotHasKey('user_id', $_SESSION);
    }

    public function testLoginBerhasilMereset_PenghitungPercobaan(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->post('login', ['email' => 'admin@majujaya.test', 'password' => 'salah' . $i])->assertStatus(401);
        }
        $this->post('login', ['email' => 'admin@majujaya.test', 'password' => $this->password()])->assertStatus(200);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('login', ['email' => 'admin@majujaya.test', 'password' => 'salah' . $i])->assertStatus(401);
        }
    }

    public function testHashLamaOtomatisDiperbaruiSaatLogin(): void
    {
        $weak = password_hash($this->password(), PASSWORD_BCRYPT, ['cost' => 4]);
        $this->db->table('users')->where('id', 1)->update(['password' => $weak]);

        $this->post('login', ['email' => 'admin@majujaya.test', 'password' => $this->password()])->assertStatus(200);

        $new = $this->db->table('users')->where('id', 1)->get()->getRowArray()['password'];
        $this->assertNotSame($weak, $new);
        $this->assertTrue(password_verify($this->password(), $new));
    }

    // ---------------- Logout dan profil ----------------

    public function testLogoutMembalasSukses(): void
    {
        // CI4 tidak benar-benar menghancurkan session saat ENVIRONMENT=testing.
        // Penghapusan session diverifikasi lewat server nyata (docs/BACKEND1.md, Uji end to end).
        $this->asAdmin()->post('logout')->assertStatus(200);
    }

    public function testLogoutTanpaLoginAmanDipanggil(): void
    {
        $this->post('logout')->assertStatus(200);
    }

    public function testMeButuhLogin(): void
    {
        $this->get('me')->assertStatus(401);
    }

    public function testMeMengembalikanProfilTanpaPassword(): void
    {
        $result = $this->asStaff()->get('me');

        $result->assertStatus(200);
        $user = $this->json($result)['data']['user'];
        $this->assertSame('staff@majujaya.test', $user['email']);
        $this->assertSame('staff', $user['role']);
        $this->assertArrayNotHasKey('password', $user);
    }

    public function testEndpointCsrfMemberiToken(): void
    {
        $data = $this->json($this->get('csrf'))['data'];

        $this->assertNotEmpty($data['token']);
        $this->assertSame('X-CSRF-TOKEN', $data['header']);
        $this->assertSame('csrf_test_name', $data['field']);
    }

    public function testPenggunaDapatMengubahNamaProfilDanPasswordSendiri(): void
    {
        $this->post('profile', ['name' => 'Tanpa Login'])->assertStatus(401);

        $res = $this->asStaff()->post('profile', ['name' => 'Staff Gudang Baru']);
        $res->assertStatus(200);
        $this->assertSame('Staff Gudang Baru', $this->json($res)['data']['user']['name']);

        $wrong = $this->asStaff()->post('profile/password', [
            'current_password'     => 'salah123',
            'new_password'         => 'RahasiaBaru123',
            'new_password_confirm' => 'RahasiaBaru123',
        ]);
        $wrong->assertStatus(422);

        $ok = $this->asStaff()->post('profile/password', [
            'current_password'     => $this->testStaffPassword,
            'new_password'         => 'RahasiaBaru123',
            'new_password_confirm' => 'RahasiaBaru123',
        ]);
        $ok->assertStatus(200);

        $this->withSession([])->post('login', [
            'email'    => 'staff@majujaya.test',
            'password' => 'RahasiaBaru123',
        ])->assertStatus(200);
    }

    public function testRegisterDibatasiSetelahSepuluhPercobaan(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->post('register', $this->validRegistration([
                'email' => "user{$i}@majujaya.test",
            ]))->assertStatus(201);
        }

        $blocked = $this->post('register', $this->validRegistration([
            'email' => 'user11@majujaya.test',
        ]));
        $blocked->assertStatus(429);
        $this->assertNotEmpty($blocked->response()->getHeaderLine('Retry-After'));

        $log = $this->db->table('security_audit_logs')
            ->where('action', 'auth.register.throttled')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($log);
    }

    public function testUpdatePasswordDibatasiDanGagalTercatatDiAuditLog(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->asStaff()->post('profile/password', [
                'current_password'     => 'salah-' . $i,
                'new_password'         => 'RahasiaBaru123',
                'new_password_confirm' => 'RahasiaBaru123',
            ])->assertStatus(422);
        }

        $failedLogs = $this->db->table('security_audit_logs')
            ->where('action', 'auth.password.failed')
            ->where('actor_user_id', 2)
            ->countAllResults();
        $this->assertSame(5, $failedLogs);

        $blocked = $this->asStaff()->post('profile/password', [
            'current_password'     => $this->testStaffPassword,
            'new_password'         => 'RahasiaBaru123',
            'new_password_confirm' => 'RahasiaBaru123',
        ]);
        $blocked->assertStatus(429);
        $this->assertNotEmpty($blocked->response()->getHeaderLine('Retry-After'));

        $throttledLog = $this->db->table('security_audit_logs')
            ->where('action', 'auth.password.throttled')
            ->where('actor_user_id', 2)
            ->get()
            ->getRowArray();
        $this->assertNotNull($throttledLog);
    }
}
