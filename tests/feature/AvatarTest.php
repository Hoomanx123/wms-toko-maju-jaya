<?php

namespace Tests\Feature;

use App\Libraries\AvatarService;
use App\Models\UserModel;
use Tests\Support\GudangFeatureTestCase;

final class AvatarTest extends GudangFeatureTestCase
{
    private string $tempDir;
    /** @var list<string> */
    private array $tempFiles = [];
    /** @var list<string> */
    private array $storedInWritable = [];

    protected function setUp(): void
    {
        parent::setUp();
        \Config\Services::resetSingle('throttler');
        cache()->clean();
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mj_avatar_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0750, true);
    }

    protected function tearDown(): void
    {
        $writableService = new AvatarService();
        foreach ($this->storedInWritable as $name) {
            $writableService->delete($name);
        }

        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        if (is_dir($this->tempDir)) {
            foreach (glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $entry) {
                @unlink($entry);
            }
            @rmdir($this->tempDir);
        }

        parent::tearDown();
    }

    public function testValidPngJpegDanWebpDisimpanDenganNamaAcak(): void
    {
        $service = new AvatarService($this->tempDir);

        $samples = [
            'image/png'  => $this->writeTempFile('.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true)),
            'image/jpeg' => $this->writeTempFile('.jpg', base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=', true)),
            'image/webp' => $this->writeTempFile('.webp', base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=', true)),
        ];

        $expectedExt = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];

        foreach ($samples as $mime => $path) {
            $result = $service->storeLocalFile($path);
            $this->assertTrue($result['ok'], "Upload {$mime} harus berhasil: " . ($result['message'] ?? ''));
            $this->assertSame($mime, $result['mime']);
            $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.' . $expectedExt[$mime] . '$/', $result['filename']);
            $this->assertNotNull($service->resolveSafePath($result['filename']));
        }
    }

    public function testMenolakMimePalsuDanUkuranMelebihi2Mb(): void
    {
        $service = new AvatarService($this->tempDir);

        $fakePng = $this->writeTempFile('.png', "<?php echo 'hack'; ?>");
        $badMime = $service->storeLocalFile($fakePng);
        $this->assertFalse($badMime['ok']);

        $oversized = $this->writeTempFile('.png', str_repeat('A', AvatarService::MAX_BYTES + 10));
        $tooBig    = $service->storeLocalFile($oversized);
        $this->assertFalse($tooBig['ok']);
        $this->assertStringContainsString('2 MB', $tooBig['message']);
    }

    public function testPathTraversalDitolak(): void
    {
        $service = new AvatarService($this->tempDir);

        foreach (['../secret.png', '..\\secret.png', 'sub/file.png', 'abc.php', "file.png\0.jpg", ''] as $bad) {
            $this->assertNull($service->resolveSafePath($bad), "Path berbahaya {$bad} harus ditolak");
        }
    }

    public function testGetAvatarDanDeleteAvatar(): void
    {
        // Kosong -> 404
        $this->asStaff()->get('profile/avatar')->assertStatus(404);

        // Upload tanpa file -> 422
        $this->asStaff()->post('profile/avatar', [])->assertStatus(422);

        // Simpan file valid ke writable/uploads/avatars/ dan tautkan ke staff (id=2)
        $writableService = new AvatarService();
        $pngPath         = $this->writeTempFile('.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true));
        $stored          = $writableService->storeLocalFile($pngPath);
        $this->assertTrue($stored['ok']);
        $this->storedInWritable[] = $stored['filename'];

        $users = new UserModel();
        $this->assertTrue($users->setAvatarPath(2, $stored['filename']));

        // User publik mengekspos avatar_url, bukan avatar_path mentah
        $publicUser = $users->findPublic(2);
        $this->assertNotNull($publicUser);
        $this->assertArrayNotHasKey('avatar_path', $publicUser);
        $this->assertStringContainsString('profile/avatar?v=', (string) $publicUser['avatar_url']);

        // GET avatar mengembalikan MIME aktual dan header nosniff
        $res = $this->asStaff()->get('profile/avatar');
        $res->assertStatus(200);
        $this->assertSame('image/png', $res->response()->getHeaderLine('Content-Type'));
        $this->assertSame('nosniff', $res->response()->getHeaderLine('X-Content-Type-Options'));

        // User lain (admin) tidak melihat avatar milik staff
        $this->asAdmin()->get('profile/avatar')->assertStatus(404);

        // DELETE membersihkan file dan kolom DB
        $del = $this->asStaff()->delete('profile/avatar');
        $del->assertStatus(200);
        $this->assertNull($this->json($del)['data']['user']['avatar_url']);
        $this->assertNull($users->getAvatarPath(2));
        $this->assertNull($writableService->resolveSafePath($stored['filename']));
        $this->asStaff()->get('profile/avatar')->assertStatus(404);
    }

    public function testUploadAvatarDibatasiDanPenolakanTercatatDiAuditLog(): void
    {
        $fakePng      = $this->writeTempFile('.png', "<?php echo 'x'; ?>");
        $superglobals = service('superglobals');
        $prevFiles    = $superglobals->getFilesArray();
        $superglobals->setFilesArray([
            'avatar' => [
                'name'     => 'fake.png',
                'type'     => 'image/png',
                'tmp_name' => $fakePng,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($fakePng),
            ],
        ]);
        try {
            $res = $this->asStaff()->post('profile/avatar', []);
            $this->assertSame(422, $res->response()->getStatusCode());
            $this->assertStringNotContainsString('wajib dipilih', $res->response()->getBody());
        } finally {
            $superglobals->setFilesArray($prevFiles);
        }

        $rejectedLog = $this->db->table('security_audit_logs')
            ->where('action', 'auth.avatar.rejected')
            ->where('actor_user_id', 2)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($rejectedLog);

        $service = new AvatarService($this->tempDir);
        $this->assertFalse($service->storeLocalFile($fakePng)['ok']);

        for ($i = 2; $i <= 10; $i++) {
            $this->asStaff()->post('profile/avatar', [])->assertStatus(422);
        }

        $blocked = $this->asStaff()->post('profile/avatar', []);
        $blocked->assertStatus(429);
        $this->assertNotEmpty($blocked->response()->getHeaderLine('Retry-After'));

        $throttledLog = $this->db->table('security_audit_logs')
            ->where('action', 'auth.avatar.throttled')
            ->where('actor_user_id', 2)
            ->get()
            ->getRowArray();
        $this->assertNotNull($throttledLog);
    }

    private function writeTempFile(string $ext, string|false $bytes): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'fixture_' . bin2hex(random_bytes(4)) . $ext;
        file_put_contents($path, $bytes === false ? '' : $bytes);
        $this->tempFiles[] = $path;

        return $path;
    }
}
